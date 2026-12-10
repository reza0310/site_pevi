<?php

/**
 * Compute shipping price in euro from total order price without shippinh price in euro.
 */
function compute_shipping_price($subtotal, $delivery_country) {
    if ($subtotal <= 0) {
        return 0;
    } else if ($delivery_country === 'FR') {
        if ($subtotal < 20) {
            // 1 jeu
            // 122g
            return (549+61+10)*1.2; // Port + carton + papier bulle / mise en boîte + TVA
        } else if ($subtotal < 50) {
            // 3 jeux
            // 455g
            return (759+229+3*10)*1.2; // Port + carton + papier bulle / mise en boîte + TVA
        } else if ($subtotal < 100) {
            // 6 jeux
            // 740g
            return (929+229+6*10)*1.2; // Port + carton + papier bulle / mise en boîte + TVA
        } else if ($subtotal < 150) {
            // 9 jeux
            // 1025g
            return (1119+229+9*10)*1.2; // Port + carton + papier bulle / mise en boîte + TVA
        } else if ($subtotal < 200) {
            // 12 jeux
            // 1310g
            return (1119+229+12*10)*1.2; // Port + carton + papier bulle / mise en boîte + TVA
        } else if ($subtotal < 250) {
            // 16 jeux
            // 1690g
            return (1119+229+16*10)*1.2; // Port + carton + papier bulle / mise en boîte + TVA
        } else {
            return 0;
        }
    } else if ($delivery_country === 'GP' || $delivery_country === 'GF' || $delivery_country === 'BL' || $delivery_country === 'MF' || $delivery_country === 'PM' || $delivery_country === 'MQ' || $delivery_country === 'YT' || $delivery_country === 'RE' || $delivery_country === 'TF') {
        if (0 < $subtotal && $subtotal < 20) {
            return (1202+61+10)*1.2;
        } else if ($subtotal < 50) {
            return (1202+229+3*10)*1.2;
        } else if ($subtotal < 100) {
            return (1900+229+6*10)*1.2;
        } else if ($subtotal < 150) {
            return (2589+229+9*10)*1.2;
        } else if ($subtotal < 200) {
            return (2589+229+12*10)*1.2;
        } else if ($subtotal < 250) {
            return (2589+229+16*10)*1.2;
        } else {
            return 0;
        }
    } else if ($delivery_country === 'GB') {
        if (0 < $subtotal && $subtotal < 20) {
            return (1899+61+10)*1.2;
        } else if ($subtotal < 50) {
            return (1899+229+3*10)*1.2;
        } else if ($subtotal < 100) {
            return (2339+229+6*10)*1.2;
        } else if ($subtotal < 150) {
            return (2619+229+9*10)*1.2;
        } else if ($subtotal < 200) {
            return (2619+229+12*10)*1.2;
        } else if ($subtotal < 250) {
            return (2619+229+16*10)*1.2;
        } else {
            return 0;
        }
    } else {
        if (0 < $subtotal && $subtotal < 20) {
            return (1499+61+10)*1.2;
        } else if ($subtotal < 50) {
            return (1499+229+3*10)*1.2;
        } else if ($subtotal < 100) {
            return (1939+229+6*10)*1.2;
        } else if ($subtotal < 150) {
            return (2219+229+9*10)*1.2;
        } else if ($subtotal < 200) {
            return (2219+229+12*10)*1.2;
        } else if ($subtotal < 250) {
            return (2219+229+16*10)*1.2;
        } else {
            return 0;
        }
    }
}

?>
