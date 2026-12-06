<?php
/**
 * Plugin Name: HLT Shop Closing Statement
 * Description: Closing AMULETUM statement below the main shop catalog.
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }
add_action( 'woocommerce_after_main_content', function () {
    if ( ! function_exists( 'is_shop' ) || ! is_shop() ) { return; }
    ?>
    <section id="hlt-shop-statement" aria-labelledby="hlt-shop-statement-title">
        <div class="container">
            <h2 id="hlt-shop-statement-title">INDUMENTARIA COMO HERRAMIENTA</h2>
            <p>No solo son piezas de algodón, es simbología y semiótica.<br class="hlt-statement-break">
            La colección AMULETUM surge como una respuesta física al ruido sistémico.<br class="hlt-statement-break">
            Cada una de estas piezas ha sido teñida artesanalmente sobre algodón peruano<br class="hlt-statement-break">
            para transformarse en un Códice: un objeto de introspección diseñado para ser<br class="hlt-statement-break">
            más consciente de tu identidad en cada etapa del viaje humano.</p>
        </div>
    </section>
    <style>
    #top #hlt-shop-statement{clear:both;background:#fff;color:#000;text-align:center;padding:32px 0 42px;}
    #top #hlt-shop-statement .container{max-width:1310px;}
    #top #hlt-shop-statement h2,#top #hlt-shop-statement p{font-family:var(--enfold-font-family-heading);font-weight:700;font-size:clamp(14px,1.35vw,22px);line-height:1.25;color:#000;letter-spacing:0;text-transform:none;margin:0;}
    @media(max-width:767px){#top #hlt-shop-statement{padding:28px 0 34px;}#top #hlt-shop-statement h2{margin-bottom:12px;}#top #hlt-shop-statement p{line-height:1.5;}#top #hlt-shop-statement .hlt-statement-break{display:none;}}
    </style>
    <?php
}, 20 );
