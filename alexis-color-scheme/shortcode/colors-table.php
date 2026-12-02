<?php
/**
 * Tabla de colores HTML (shortcode [color-scheme-table]).
 *
 * Los datos salen de colors.json (única fuente). Los valores que se copian
 * (HEX, RGB, HSL y nombre) se calculan aquí, en el servidor, una sola vez.
 */

if (!defined('ABSPATH') && !defined('ALEXIS_CS_TEST')) {
    exit;
}

if (!function_exists('alexis_cs_luminance')) {
    /** Luminancia relativa según WCAG 2.x. */
    function alexis_cs_luminance($r, $g, $b)
    {
        $c = array($r / 255, $g / 255, $b / 255);
        foreach ($c as $i => $v) {
            $c[$i] = ($v <= 0.04045) ? $v / 12.92 : pow(($v + 0.055) / 1.055, 2.4);
        }
        return 0.2126 * $c[0] + 0.7152 * $c[1] + 0.0722 * $c[2];
    }
}

if (!function_exists('alexis_cs_text_color')) {
    /** Devuelve el color de texto (negro o blanco) con más contraste sobre el fondo. */
    function alexis_cs_text_color($r, $g, $b)
    {
        $l = alexis_cs_luminance($r, $g, $b);
        $contrast_black = ($l + 0.05) / 0.05;
        $contrast_white = 1.05 / ($l + 0.05);
        return ($contrast_black >= $contrast_white) ? '#000000' : '#ffffff';
    }
}

if (!function_exists('alexis_cs_hsl')) {
    /** Convierte RGB a la cadena hsl() con valores redondeados. */
    function alexis_cs_hsl($r, $g, $b)
    {
        $r /= 255;
        $g /= 255;
        $b /= 255;
        $max = max($r, $g, $b);
        $min = min($r, $g, $b);
        $l = ($max + $min) / 2;
        $h = 0;
        $s = 0;
        if ($max != $min) {
            $d = $max - $min;
            $s = ($l > 0.5) ? $d / (2 - $max - $min) : $d / ($max + $min);
            if ($max == $r) {
                $h = ($g - $b) / $d + (($g < $b) ? 6 : 0);
            } elseif ($max == $g) {
                $h = ($b - $r) / $d + 2;
            } else {
                $h = ($r - $g) / $d + 4;
            }
            $h /= 6;
        }
        return 'hsl(' . round($h * 360) . ', ' . round($s * 100) . '%, ' . round($l * 100) . '%)';
    }
}

if (!function_exists('alexis_cs_copy_button')) {
    /** Botón de copiar de una fila: guarda los valores; el menú es uno solo para toda la tabla. */
    function alexis_cs_copy_button($color)
    {
        $r = (int) $color['rgb']['r'];
        $g = (int) $color['rgb']['g'];
        $b = (int) $color['rgb']['b'];
        $html  = '<button type="button" class="acs-copy-btn" aria-haspopup="menu" aria-expanded="false"';
        $html .= ' aria-label="' . esc_attr('Copiar el código de ' . $color['name']) . '"';
        $html .= ' data-hex="' . esc_attr(strtoupper($color['hex'])) . '"';
        $html .= ' data-rgb="' . esc_attr('rgb(' . $r . ', ' . $g . ', ' . $b . ')') . '"';
        $html .= ' data-hsl="' . esc_attr(alexis_cs_hsl($r, $g, $b)) . '"';
        $html .= ' data-name="' . esc_attr(strtolower($color['name'])) . '">';
        $html .= '<svg class="acs-icon" aria-hidden="true" focusable="false"><use href="#acs-copy-icon"></use></svg>';
        $html .= '</button>';
        return $html;
    }
}

if (!function_exists('alexis_cs_group_name')) {
    /** Nombre del grupo en español. Los nombres de los colores se quedan en inglés: son código. */
    function alexis_cs_group_name($name)
    {
        $map = array(
            'Red' => 'Rojos',
            'Pink' => 'Rosas',
            'Orange' => 'Naranjas',
            'Yellow' => 'Amarillos',
            'Purple' => 'Morados',
            'Brown' => 'Marrones',
            'Basic Colors' => 'Colores básicos',
            'Green' => 'Verdes',
            'Blue' => 'Azules',
            'White Tones' => 'Blancos',
            'Gray' => 'Grises',
        );
        return isset($map[$name]) ? $map[$name] : $name;
    }
}

if (!function_exists('alexis_cs_table')) {
    /** Una tabla con los grupos de colores indicados. */
    function alexis_cs_table($groups)
    {
        $html  = '<table class="acs-table">';
        $html .= '<thead><tr><th scope="col">Nombre</th><th scope="col">HEX</th><th scope="col">RGB</th><th scope="col"><span class="acs-sr">Copiar</span></th></tr></thead><tbody>';
        foreach ($groups as $group) {
            $html .= '<tr class="acs-group"><th scope="rowgroup" colspan="4">' . esc_html(alexis_cs_group_name($group['name'])) . '</th></tr>';
            foreach ($group['colors'] as $color) {
                $r = (int) $color['rgb']['r'];
                $g = (int) $color['rgb']['g'];
                $b = (int) $color['rgb']['b'];
                $hex = strtoupper($color['hex']);
                $text = alexis_cs_text_color($r, $g, $b);
                $html .= '<tr class="acs-color" style="background-color:' . esc_attr($hex) . ';color:' . $text . ';">';
                $html .= '<td>' . esc_html($color['name']) . '</td>';
                $html .= '<td>' . esc_html($hex) . '</td>';
                $html .= '<td>' . $r . ', ' . $g . ', ' . $b . '</td>';
                $html .= '<td>' . alexis_cs_copy_button($color) . '</td>';
                $html .= '</tr>';
            }
        }
        $html .= '</tbody></table>';
        return $html;
    }
}

$alexis_cs_colors = json_decode(file_get_contents(__DIR__ . '/colors.json'), true);

if (!is_array($alexis_cs_colors)) {
    echo '<p>No se pudo cargar la tabla de colores.</p>';
    return;
}

// Reparto en dos tablas con las mismas filas a cada lado (7 grupos | 4 grupos).
$alexis_cs_midpoint = ceil(count($alexis_cs_colors) / 2) + 1;
?>
<style>
    .acs-tables {
        display: flex;
        flex-wrap: nowrap;
        width: 100%;
        gap: 20px;
        align-items: flex-start;
    }

    .acs-table {
        border-collapse: collapse;
        width: 50%;
        margin-bottom: 20px;
    }

    @media (max-width: 768px) {
        .acs-tables {
            flex-wrap: wrap;
        }

        .acs-table {
            width: 100%;
        }
    }

    .acs-table th,
    .acs-table td {
        padding: 8px;
        text-align: left;
        border-bottom: 1px solid rgba(127, 127, 127, 0.3);
    }

    .acs-table .acs-group th {
        font-weight: bold;
        font-size: 1.2em;
        padding-top: 16px;
    }

    .acs-table .acs-color td {
        font-size: 0.9rem;
        font-weight: 600;
    }

    .acs-sr {
        position: absolute;
        width: 1px;
        height: 1px;
        overflow: hidden;
        clip: rect(0 0 0 0);
        white-space: nowrap;
    }

        .acs-copy-btn {
        background: transparent;
        color: inherit;
        border: 1px solid currentColor;
        border-radius: 8px;
        padding: 6px;
        line-height: 0;
        cursor: pointer;
    }

    .acs-icon {
        width: 20px;
        height: 20px;
        fill: currentColor;
    }

    .acs-copy-menu {
        position: absolute;
        z-index: 100;
        min-width: 150px;
        border: 1px solid currentColor;
        border-radius: 8px;
        box-shadow: 0 8px 16px rgba(0, 0, 0, 0.25);
        overflow: hidden;
    }

    .acs-copy-menu button {
        display: block;
        width: 100%;
        background: transparent;
        color: inherit;
        border: 0;
        padding: 10px 14px;
        text-align: left;
        font: inherit;
        font-size: 0.9rem;
        cursor: pointer;
    }

    .acs-copy-menu button:hover,
    .acs-copy-menu button:focus-visible {
        text-decoration: underline;
    }
</style>

<svg width="0" height="0" style="position:absolute" aria-hidden="true" focusable="false">
    <symbol id="acs-copy-icon" viewBox="0 0 24 24">
        <path d="M5 22q-.825 0-1.413-.587Q3 20.825 3 20V6h2v14h11v2Zm4-4q-.825 0-1.412-.587Q7 16.825 7 16V4q0-.825.588-1.413Q8.175 2 9 2h9q.825 0 1.413.587Q20 3.175 20 4v12q0 .825-.587 1.413Q18.825 18 18 18Zm0-2h9V4H9v12Zm0 0V4v12Z" />
    </symbol>
</svg>

<div class="acs-copy-menu" id="acs-copy-menu" role="menu" hidden>
    <button type="button" role="menuitem" data-key="hex">Copiar HEX</button>
    <button type="button" role="menuitem" data-key="rgb">Copiar RGB</button>
    <button type="button" role="menuitem" data-key="hsl">Copiar HSL</button>
    <button type="button" role="menuitem" data-key="name">Copiar nombre</button>
</div>

<div class="acs-tables">
    <?php
    echo alexis_cs_table(array_slice($alexis_cs_colors, 0, $alexis_cs_midpoint));
    echo alexis_cs_table(array_slice($alexis_cs_colors, $alexis_cs_midpoint));
    ?>
</div>

<script>
    (function () {
        if (window.alexisCsTableReady) {
            return;
        }
        window.alexisCsTableReady = true;

        var menu = null;
        var current = null;

        function getMenu() {
            if (!menu) {
                menu = document.getElementById('acs-copy-menu');
                document.body.appendChild(menu); /* fuera de la tabla, para que nada lo recorte */
            }
            return menu;
        }

        function closeMenu() {
            if (menu && !menu.hidden) {
                menu.hidden = true;
            }
            if (current) {
                current.setAttribute('aria-expanded', 'false');
                current = null;
            }
        }

        function openMenu(button) {
            var m = getMenu();
            var row = button.closest('tr');
            var style = window.getComputedStyle(row);
            /* el menú usa los mismos colores que su fila: mismo contraste, sin colores fijos */
            m.style.backgroundColor = style.backgroundColor;
            m.style.color = style.color;
            m.hidden = false;
            var box = button.getBoundingClientRect();
            var left = window.scrollX + box.right - m.offsetWidth;
            m.style.left = Math.max(window.scrollX + 8, left) + 'px';
            m.style.top = (window.scrollY + box.bottom + 4) + 'px';
            button.setAttribute('aria-expanded', 'true');
            current = button;
            m.querySelector('button').focus();
        }

        function legacyCopy(text) {
            return new Promise(function (resolve, reject) {
                var area = document.createElement('textarea');
                area.value = text;
                area.setAttribute('readonly', '');
                area.style.position = 'absolute';
                area.style.left = '-9999px';
                document.body.appendChild(area);
                area.select();
                var ok = false;
                try {
                    ok = document.execCommand('copy');
                } catch (e) {
                    ok = false;
                }
                document.body.removeChild(area);
                if (ok) {
                    resolve();
                } else {
                    reject();
                }
            });
        }

        function copyText(text) {
            if (navigator.clipboard && window.isSecureContext) {
                return navigator.clipboard.writeText(text).catch(function () {
                    return legacyCopy(text);
                });
            }
            return legacyCopy(text);
        }

        document.addEventListener('click', function (event) {
            var button = event.target.closest('.acs-copy-btn');
            if (button) {
                var wasOpen = (button === current);
                closeMenu();
                if (!wasOpen) {
                    openMenu(button);
                }
                return;
            }

            var option = event.target.closest('#acs-copy-menu [data-key]');
            if (option && current) {
                var source = current;
                var label = option.textContent;
                var value = source.getAttribute('data-' + option.getAttribute('data-key'));
                copyText(value).then(function () {
                    option.textContent = '¡Copiado!';
                }, function () {
                    option.textContent = 'No se pudo copiar';
                });
                setTimeout(function () {
                    option.textContent = label;
                    closeMenu();
                    source.focus();
                }, 1000);
                return;
            }

            if (!event.target.closest('#acs-copy-menu')) {
                closeMenu();
            }
        });

        document.addEventListener('keydown', function (event) {
            if (event.key === 'Escape' && current) {
                var source = current;
                closeMenu();
                source.focus();
            }
        });

        window.addEventListener('resize', closeMenu);
    })();
</script>
