<?php
declare(strict_types=1);

/**
 * Meta Pixel (Facebook) untuk halaman publik aplikasi event.
 * ID disamakan dengan landing page: 1470244968547077.
 *
 * Catatan: halaman admin sengaja tidak memuat pixel agar kunjungan
 * internal tidak ikut tercatat sebagai traffic iklan.
 */
const META_PIXEL_ID = '1470244968547077';
?>
  <!-- Meta Pixel Code -->
  <script>
    !function(f,b,e,v,n,t,s)
    {if(f.fbq)return;n=f.fbq=function(){n.callMethod?
    n.callMethod.apply(n,arguments):n.queue.push(arguments)};
    if(!f._fbq)f._fbq=n;n.push=n;n.loaded=!0;n.version='2.0';
    n.queue=[];t=b.createElement(e);t.async=!0;
    t.src=v;s=b.getElementsByTagName(e)[0];
    s.parentNode.insertBefore(t,s)}(window, document,'script',
    'https://connect.facebook.net/en_US/fbevents.js');
    fbq('init', '<?= META_PIXEL_ID ?>');
    fbq('track', 'PageView');
  </script>
  <noscript><img height="1" width="1" style="display:none"
    src="https://www.facebook.com/tr?id=<?= META_PIXEL_ID ?>&amp;ev=PageView&amp;noscript=1"
    alt=""></noscript>
  <!-- End Meta Pixel Code -->
