<?php
/*
Plugin Name: iLovePDF Tool
Description: Merge, Compress, Split PDF inside WordPress (Elementor-safe redirect + Add more popup + Back clears session)
Version: 3.1
Author: Gayatri
*/

if (!defined('ABSPATH')) exit;

// ============ Session & Output Buffer ============
add_action('init', function () {
    if (!session_id()) session_start();
    if (!ob_get_level()) ob_start();
});


add_action('template_redirect', function () {
    if (isset($_GET['ilovepdf_back']) && $_GET['ilovepdf_back'] == '1') {
        unset($_SESSION['uploaded_pdfs']);
        unset($_SESSION['merged_pdf_url']);

        // जर referer parameter असेल तर त्याला redirect
        if (!empty($_GET['ref'])) {
            wp_safe_redirect(esc_url_raw($_GET['ref']));
        } 
        // नाहीतर fallback page
        else {
            wp_safe_redirect(site_url('/ilovepdf/'));
        }
        exit;
    }
});
// Upload किंवा Add More PDF करताना referer save
add_action('init', function () {
    if (!isset($_SESSION['ilovepdf_ref'])) {
        $ref = wp_get_referer();
        if ($ref) {
            $_SESSION['ilovepdf_ref'] = $ref;
        } else {
            $_SESSION['ilovepdf_ref'] = site_url('/ilovepdf/');
        }
    }
});





// Slugs (change if your slugs differ)
function ilovepdf_upload_page_url()       { return site_url('/ilovepdf/'); }
function ilovepdf_merge_page_url($args=[]) { return add_query_arg($args, site_url('/ilovepdf/merge_after_upload/')); }

// Auto-clear session when user lands on upload page (fresh start even on browser back)
add_action('template_redirect', function () {
    $current = home_url(add_query_arg([], $_SERVER['REQUEST_URI']));
    if (trailingslashit($current) === trailingslashit(ilovepdf_upload_page_url())) {
        unset($_SESSION['uploaded_pdfs'], $_SESSION['merged_pdf_url']);
    }
});

// ============ Handle ALL form submits (Elementor-safe) ============
add_action('template_redirect', function () {
    // Back button → clear session & go to upload page
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['reset_session'])) {
        unset($_SESSION['uploaded_pdfs'], $_SESSION['merged_pdf_url']);
        wp_safe_redirect(ilovepdf_upload_page_url());
        ob_end_flush(); exit;
    }

    // First upload from upload page
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['go_to_merge'])) {
        ilovepdf_handle_upload();
        wp_safe_redirect(ilovepdf_merge_page_url());
        ob_end_flush(); exit;
    }

    // Add more from merge page
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_more_pdfs'])) {
        ilovepdf_handle_upload();
        wp_safe_redirect(ilovepdf_merge_page_url());
        ob_end_flush(); exit;
    }

    // Merge PDFs
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['merge_pdfs'])) {
        $merged_url = ilovepdf_merge_pdfs();
        if ($merged_url) {
            $_SESSION['merged_pdf_url'] = $merged_url;
            // flash via query param
            wp_safe_redirect(ilovepdf_merge_page_url(['merged'=>'1']));
            ob_end_flush(); exit;
        }
    }
});
add_action('init', function () {
    if (isset($_GET['remove_pdf']) && is_numeric($_GET['remove_pdf'])) {
        $index = intval($_GET['remove_pdf']);
        
        if (!empty($_SESSION['uploaded_pdfs'][$index])) {
            // Optionally delete file from server
            if (file_exists($_SESSION['uploaded_pdfs'][$index]['path'])) {
                unlink($_SESSION['uploaded_pdfs'][$index]['path']);
            }
            unset($_SESSION['uploaded_pdfs'][$index]);

            // Re-index array
            $_SESSION['uploaded_pdfs'] = array_values($_SESSION['uploaded_pdfs']);
        }

        // Redirect to avoid refreshing deletion on reload
        wp_safe_redirect(remove_query_arg('remove_pdf'));
        exit;
    }
});

// ============ Upload Handler ============
function ilovepdf_handle_upload() {
    if (empty($_FILES['pdf_files']['name'][0])) return;

    $upload = wp_upload_dir();
    $basedir = trailingslashit($upload['basedir']);
    $baseurl = trailingslashit($upload['baseurl']);

    if (!isset($_SESSION['uploaded_pdfs'])) $_SESSION['uploaded_pdfs'] = [];

    foreach ($_FILES['pdf_files']['tmp_name'] as $i => $tmp) {
        $err  = (int)($_FILES['pdf_files']['error'][$i] ?? 0);
        $name = sanitize_file_name($_FILES['pdf_files']['name'][$i] ?? '');

        if ($err === UPLOAD_ERR_OK && $tmp && is_uploaded_file($tmp)) {
            // quick mime guard
            $mime = @mime_content_type($tmp);
            if (stripos((string)$mime, 'pdf') === false) continue;

            $unique = wp_unique_filename($basedir, $name ?: ('file_'.time().'.pdf'));
            $target = $basedir . $unique;

            if (move_uploaded_file($tmp, $target)) {
                $_SESSION['uploaded_pdfs'][] = [
                    'name' => $unique,
                    'path' => $target,
                    'url'  => $baseurl . $unique,
                ];
            }
        }
    }
}

// ============ Merge PDFs (FPDI) ============
function ilovepdf_merge_pdfs() {
    if (empty($_SESSION['uploaded_pdfs'])) return false;

    if (!class_exists('setasign\Fpdi\Fpdi')) {
        // require composer autoload (fpdf/fpdi installed in this plugin folder)
        $autoload = __DIR__ . '/vendor/autoload.php';
        if (file_exists($autoload)) require_once $autoload;
    }

    if (!class_exists('\setasign\Fpdi\Fpdi')) {
        // FPDI not installed
        return false;
    }

    $upload  = wp_upload_dir();
    $basedir = trailingslashit($upload['basedir']);
    $baseurl = trailingslashit($upload['baseurl']);
    $pdf     = new \setasign\Fpdi\Fpdi();

    foreach ($_SESSION['uploaded_pdfs'] as $file) {
        try {
            $pageCount = $pdf->setSourceFile($file['path']);
        } catch (\setasign\Fpdi\PdfParser\CrossReference\CrossReferenceException $e) {
            // Encrypted / password-protected PDF
            echo "<script>alert('One of your PDFs is password protected and cannot be merged. Please remove the password and try again.');window.location.href='".esc_url(ilovepdf_upload_page_url())."';</script>";
            unset($_SESSION['uploaded_pdfs'], $_SESSION['merged_pdf_url']);
            exit;
        } catch (\Throwable $e) {
            echo "<script>alert('Unable to read one of the PDFs. Please try different files.');window.location.href='".esc_url(ilovepdf_upload_page_url())."';</script>";
            unset($_SESSION['uploaded_pdfs'], $_SESSION['merged_pdf_url']);
            exit;
        }

        for ($p = 1; $p <= $pageCount; $p++) {
            $tplId = $pdf->importPage($p);
            $size  = $pdf->getTemplateSize($tplId);
            $pdf->AddPage($size['orientation'], [$size['width'], $size['height']]);
            $pdf->useTemplate($tplId);
        }
    }

    $merged_name = 'merged_' . time() . '.pdf';
    $merged_path = $basedir . $merged_name;
    $merged_url  = $baseurl . $merged_name;

    // Save merged file to uploads; browser will open it via URL
    $pdf->Output($merged_path, 'F');

    return $merged_url;
}

// ============ Upload Page Shortcode ============
function ilovepdf_upload_shortcode() {
    $nonce = wp_create_nonce('ilovepdf_upload_nonce');
    ob_start(); ?>
 

    <form method="post" enctype="multipart/form-data" class="pdf-upload-form">
        <input type="hidden" name="ilovepdf_upload_nonce" value="<?php echo esc_attr($nonce); ?>">
        <input type="file" id="pdf_files" name="pdf_files[]" accept="application/pdf" multiple required>
        <label for="pdf_files" class="custom-file-label">Select PDF Files</label>
        <div class="file-names" id="fileList">No files selected</div>
        <button type="submit" name="go_to_merge" class="next-btn">Next</button>
    </form>
    <script>
      (function(){
        const input = document.getElementById('pdf_files');
        const list  = document.getElementById('fileList');
        if(input){ input.addEventListener('change', function(){
          list.textContent = this.files.length ? Array.from(this.files).map(f => f.name).join(', ') : 'No files selected';
        });}
      })();
    </script>
    <?php
    return ob_get_clean();
}
add_shortcode('ilovepdf_upload', 'ilovepdf_upload_shortcode');

// ============ Merge Page Shortcode ============
function ilovepdf_merge_page_shortcode() {
    $nonce = wp_create_nonce('ilovepdf_upload_nonce');
    ob_start(); ?>
<div class="merge-actions">
    <div class="back-btn-div">
     <p><a href="<?php echo esc_url($back_url); ?>" class="back-btn">← Back</a></p>
    </div>
    <h3 class="upload_files">Uploaded Files</h3>
    <?php if (!empty($_SESSION['uploaded_pdfs'])): ?>

      <div class="uploaded-files files_uploded">
    <?php foreach ($_SESSION['uploaded_pdfs'] as $index => $file): ?>
        <div class="file-item">
            
            <!-- Main flex container -->
            <div class="file-info">
                <span><?php echo esc_html($file['name']); ?></span>
                <a href="<?php echo esc_url($file['url']); ?>" target="_blank" rel="noopener">View</a>
            </div>
            
            <div class="file-remove">
                <a href="<?php echo esc_url(add_query_arg('remove_pdf', $index)); ?>" 
                   class="remove-btn" 
                   title="Remove this PDF">×</a>
            </div>

        </div>
    <?php endforeach; ?>

    <div class="add_more_section">
        <p style="margin:14px 0;">
            <button type="button" id="addMoreBtn" class="add-more-btn">+ Add more files</button>
        </p>
    </div>
</div>

        </div>
    <?php else: ?>
        <p>No files uploaded yet.</p>

    <?php endif; ?>
   
</div>


<?php 
$referer = wp_get_referer();
$back_url = add_query_arg([
    'ilovepdf_back' => '1',
    'ref' => urlencode($referer ? $referer : site_url('/ilovepdf/'))
], site_url('/ilovepdf/'));
?>

<!-- Hidden Add More form (opens file picker) -->
        <form method="post" enctype="multipart/form-data" id="addMoreForm" style="display:none;">
            <input type="hidden" name="ilovepdf_upload_nonce" value="<?php echo esc_attr($nonce); ?>">
            <input type="file" name="pdf_files[]" id="add_more_input" accept="application/pdf" multiple>
            <input type="hidden" name="add_more_pdfs" value="1">
        </form>

      

        <!-- Merge Button -->
        <form method="post" class="merge-download-btn">
            <input type="hidden" name="merge_pdfs" value="1">
            <button type="submit" class="merge-btn">Merge & Download PDF</button>
        </form>
    </div>

    <?php if (isset($_GET['merged']) && $_GET['merged'] == '1' && !empty($_SESSION['merged_pdf_url'])): ?>
        <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
        <script>
          (function(){
            Swal.fire({
              icon: 'success',
              title: 'PDF merged successfully!',
              text: 'Your merged PDF will open now.',
              confirmButtonText: 'OK'
            }).then(() => {
              // Open merged file in same tab (browser will open or download)
              window.location.href = "<?php echo esc_url($_SESSION['merged_pdf_url']); ?>";
              // Optional: after a short delay, clear session by navigating back to upload (fresh start)
              setTimeout(function(){ window.location.href = "<?php echo esc_url(ilovepdf_upload_page_url()); ?>"; }, 1500);
            });
          })();
        </script>
    <?php endif; ?>

    <script>
      (function(){
        const btn  = document.getElementById('addMoreBtn');
        const file = document.getElementById('add_more_input');
        if(btn && file){
          btn.addEventListener('click', () => file.click());
          file.addEventListener('change', function(){
            if(this.files.length){ document.getElementById('addMoreForm').submit(); }
          });
        }
      })();
    </script>

    <?php
    return ob_get_clean();
}
add_shortcode('ilovepdf_merge_page', 'ilovepdf_merge_page_shortcode');
