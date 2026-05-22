<?php
/**
 * Hyperspeed Component Helper
 * Includes Three.js and postprocessing libraries for Reactbits Hyperspeed component
 */

/**
 * Output Three.js and postprocessing CDN scripts
 */
function hyperspeed_cdn_scripts() {
    ?>
    <!-- Three.js Core -->
    <script src="https://cdnjs.cloudflare.com/ajax/libs/three.js/r128/three.min.js"></script>
    
    <!-- Postprocessing Library (for bloom effects) -->
    <script src="https://unpkg.com/postprocessing@6.35.0/build/postprocessing.umd.js"></script>
    
    <style>
        #lights {
            width: 100%;
            height: 100%;
            overflow: hidden;
            position: absolute;
            top: 0;
            left: 0;
        }
        
        #lights canvas {
            width: 100%;
            height: 100%;
            display: block;
        }
        
        .hyperspeed-container {
            position: relative;
            width: 100%;
            height: 100%;
            overflow: hidden;
        }
    </style>
    <?php
}

/**
 * Create a Hyperspeed container
 * @param string $id The ID of the container (default: 'lights')
 * @param string $class Additional CSS classes
 * @param int $height Height in pixels or viewport units (default: 600)
 */
function hyperspeed_container($id = 'lights', $class = '', $height = 600) {
    $heightStyle = is_numeric($height) ? $height . 'px' : $height;
    echo '<div id="' . htmlspecialchars($id) . '" class="hyperspeed-container ' . htmlspecialchars($class) . '" style="height: ' . htmlspecialchars($heightStyle) . ';"></div>';
}

