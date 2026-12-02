<?php
/**
 * Selector de color (shortcode [color-scheme-picker]).
 */

if (!defined('ABSPATH') && !defined('ALEXIS_CS_TEST')) {
    exit;
}
?>
<style>
    .color-picker {
        display: flex;
        flex-direction: row;
        flex-wrap: nowrap;
        width: 100%;
        justify-content: center;
        gap: 3rem;
    }

    @media (max-width: 640px) {
        .color-picker {
            flex-direction: column;
            align-items: center;
        }
    }

    #information {
        display: flex;
        flex-direction: column;
        justify-content: space-around;
        align-items: center;
        margin-bottom: 20px;
        width: min-content;
    }

    #information-color-panel {
        display: flex;
        flex-direction: row;
        justify-content: center;
        align-items: flex-start;
        gap: 0.5rem;
        font-size: 0.9rem;
    }

    #information-color-box {
        width: 100px;
        height: 100px;
        border: 1px solid rgba(127, 127, 127, 0.5);
    }

    #information-color-panel div {
        margin-bottom: 5px;
    }

    #color-details {
        display: flex;
        flex-direction: column;
        justify-content: space-around;
        align-items: flex-start;
    }

    #color-details div {
        margin-bottom: 6px;
    }

    #color-details label {
        display: block;
        font-weight: 700;
    }

    .acs-note {
        font-weight: 400;
        font-size: 0.8em;
        opacity: 0.8;
    }

    #information-color-panel--color_name {
        font-size: 1.5rem;
        font-weight: 700;
        align-items: flex-start;
    }

    .color-picker input {
        border: 1px solid rgba(127, 127, 127, 0.5);
        padding: 4px;
        font-weight: 700;
        font-size: 1.1rem;
        background: transparent;
        color: inherit;
    }

    #color-name-input {
        font-size: 1.5rem;
        width: 100%;
        text-align: center;
    }
</style>

<section class="color-picker alignfull">
    <div id="picker"></div>
    <div id="information">
        <div id="information-color-box"></div>
        <div id="information-color-panel--color_name">
            <label class="acs-sr" for="color-name-input">Escribe un nombre de color o un código</label>
            <input type="text" id="color-name-input" value="" placeholder="tomato o #ff6347" autocomplete="off" spellcheck="false">
        </div>
        <div id="information-color-panel">
            <div style="display: flex; flex-direction: column">
                <div><strong>R:</strong> <span id="r-value"></span></div>
                <div><strong>G:</strong> <span id="g-value"></span></div>
                <div><strong>B:</strong> <span id="b-value"></span></div>
            </div>
            <div style="display: flex; flex-direction: column">
                <div><strong>H:</strong> <span id="h-value"></span></div>
                <div><strong>S:</strong> <span id="s-value"></span></div>
                <div><strong>L:</strong> <span id="l-value"></span></div>
            </div>
        </div>
    </div>
    <div id="color-details">
        <div><label for="hex-value">HEX</label><input type="text" id="hex-value" value="" spellcheck="false"></div>
        <div><label for="rgb-value">RGB</label><input type="text" id="rgb-value" value="" spellcheck="false"></div>
        <div><label for="hsl-value">HSL</label><input type="text" id="hsl-value" value="" spellcheck="false"></div>
        <div><label for="hwb-value">HWB</label><input type="text" id="hwb-value" value="" spellcheck="false"></div>
        <div><label for="hsv-value">HSV <span class="acs-note">(no es CSS)</span></label><input type="text" id="hsv-value" value="" spellcheck="false"></div>
        <div><label for="cmyk-value">CMYK <span class="acs-note">(no es CSS; es para imprenta)</span></label><input type="text" id="cmyk-value" value="" spellcheck="false"></div>
    </div>
</section>

<style>
    .acs-sr {
        position: absolute;
        width: 1px;
        height: 1px;
        overflow: hidden;
        clip: rect(0 0 0 0);
        white-space: nowrap;
    }
</style>

<script src="https://cdn.jsdelivr.net/npm/@jaames/iro@5.5.2/dist/iro.min.js"></script>
<script>
    (function () {
        if (!window.iro || !document.getElementById('picker')) {
            return;
        }

        function convertRGBToHWB(rgb) {
            var r = rgb.r / 255;
            var g = rgb.g / 255;
            var b = rgb.b / 255;
            var max = Math.max(r, g, b);
            var min = Math.min(r, g, b);
            var chroma = max - min;
            var hue = 0;

            if (chroma !== 0) {
                if (max === r) {
                    hue = ((g - b) / chroma) % 6;
                } else if (max === g) {
                    hue = ((b - r) / chroma) + 2;
                } else {
                    hue = ((r - g) / chroma) + 4;
                }
                hue = Math.round(hue * 60);
                if (hue < 0) {
                    hue += 360;
                }
            }

            return {
                h: hue,
                w: Math.round(min * 100),
                b: Math.round((1 - max) * 100)
            };
        }

        function convertRGBToCMYK(rgb) {
            var r = rgb.r / 255;
            var g = rgb.g / 255;
            var b = rgb.b / 255;
            var k = 1 - Math.max(r, g, b);
            if (k >= 1) {
                return { c: 0, m: 0, y: 0, k: 100 };
            }
            return {
                c: Math.round((1 - r - k) / (1 - k) * 100),
                m: Math.round((1 - g - k) / (1 - k) * 100),
                y: Math.round((1 - b - k) / (1 - k) * 100),
                k: Math.round(k * 100)
            };
        }

        function convertHWBToRGB(h, w, bl) {
            w = w / 100;
            bl = bl / 100;
            if (w + bl >= 1) {
                var gray = Math.round(w / (w + bl) * 255);
                return { r: gray, g: gray, b: gray };
            }
            var chroma = 1 - w - bl;
            var x = chroma * (1 - Math.abs((h / 60) % 2 - 1));
            var r = 0, g = 0, b = 0;
            if (h < 60) { r = chroma; g = x; }
            else if (h < 120) { r = x; g = chroma; }
            else if (h < 180) { g = chroma; b = x; }
            else if (h < 240) { g = x; b = chroma; }
            else if (h < 300) { r = x; b = chroma; }
            else { r = chroma; b = x; }
            return {
                r: Math.round((r + w) * 255),
                g: Math.round((g + w) * 255),
                b: Math.round((b + w) * 255)
            };
        }

        function convertCMYKToRGB(c, m, y, k) {
            c /= 100; m /= 100; y /= 100; k /= 100;
            return {
                r: Math.round(255 * (1 - Math.min(1, c * (1 - k) + k))),
                g: Math.round(255 * (1 - Math.min(1, m * (1 - k) + k))),
                b: Math.round(255 * (1 - Math.min(1, y * (1 - k) + k)))
            };
        }

        /* Convierte cualquier color CSS (nombre, HEX, rgb(), hsl()…) a HEX usando el propio navegador. */
        var probe = document.createElement('canvas').getContext('2d');
        function cssColorToHex(value) {
            value = value.trim();
            if (!value) {
                return null;
            }
            probe.fillStyle = '#010203';
            probe.fillStyle = value;
            var first = probe.fillStyle;
            probe.fillStyle = '#030201';
            probe.fillStyle = value;
            if (probe.fillStyle !== first) {
                return null; /* el navegador no lo reconoce como color */
            }
            return first.charAt(0) === '#' ? first : null;
        }

        function numbers(text) {
            var found = text.match(/\d+(\.\d+)?/g);
            return found ? found.map(Number) : [];
        }

        var colorPicker = new iro.ColorPicker('#picker', {
            display: 'block',
            color: 'rgb(255, 0, 0)',
            borderWidth: 1,
            borderColor: '#fff',
            layoutDirection: 'horizontal',
            layout: [
                { component: iro.ui.Box },
                { component: iro.ui.Slider, options: { id: 'hue-slider', sliderType: 'hue', sliderShape: 'bar' } }
            ]
        });

        var fields = {
            name: document.getElementById('color-name-input'),
            hex: document.getElementById('hex-value'),
            rgb: document.getElementById('rgb-value'),
            hsl: document.getElementById('hsl-value'),
            hsv: document.getElementById('hsv-value'),
            hwb: document.getElementById('hwb-value'),
            cmyk: document.getElementById('cmyk-value')
        };

        function render(color, source) {
            var rgb = color.rgb;
            var hsl = color.hsl;
            var hsv = color.hsv;
            var hwb = convertRGBToHWB(rgb);
            var cmyk = convertRGBToCMYK(rgb);
            var values = {
                name: color.hexString,
                hex: color.hexString,
                rgb: 'rgb(' + rgb.r + ', ' + rgb.g + ', ' + rgb.b + ')',
                hsl: 'hsl(' + Math.round(hsl.h) + ', ' + Math.round(hsl.s) + '%, ' + Math.round(hsl.l) + '%)',
                hsv: 'hsv(' + Math.round(hsv.h) + ', ' + Math.round(hsv.s) + '%, ' + Math.round(hsv.v) + '%)',
                hwb: 'hwb(' + hwb.h + ' ' + hwb.w + '% ' + hwb.b + '%)',
                cmyk: 'cmyk(' + cmyk.c + '%, ' + cmyk.m + '%, ' + cmyk.y + '%, ' + cmyk.k + '%)'
            };
            Object.keys(fields).forEach(function (key) {
                /* no se reescribe el campo que la persona está escribiendo */
                if (key !== source) {
                    fields[key].value = values[key];
                }
            });
            document.getElementById('information-color-box').style.backgroundColor = color.hexString;
            document.getElementById('r-value').textContent = rgb.r;
            document.getElementById('g-value').textContent = rgb.g;
            document.getElementById('b-value').textContent = rgb.b;
            document.getElementById('h-value').textContent = Math.round(hsl.h);
            document.getElementById('s-value').textContent = Math.round(hsl.s) + '%';
            document.getElementById('l-value').textContent = Math.round(hsl.l) + '%';
        }

        var typingIn = null;
        colorPicker.on(['color:init', 'color:change'], function (color) {
            render(color, typingIn);
        });

        function listen(key, handler) {
            fields[key].addEventListener('input', function () {
                typingIn = key;
                handler(this.value);
                typingIn = null;
            });
            fields[key].addEventListener('change', function () {
                render(colorPicker.color, null);
            });
        }

        listen('name', function (value) {
            var hex = cssColorToHex(value);
            if (hex) {
                colorPicker.color.hexString = hex;
            }
        });
        listen('hex', function (value) {
            var hex = cssColorToHex(value);
            if (hex) {
                colorPicker.color.hexString = hex;
            }
        });
        listen('rgb', function (value) {
            var n = numbers(value);
            if (n.length >= 3) {
                colorPicker.color.rgb = { r: Math.min(255, n[0]), g: Math.min(255, n[1]), b: Math.min(255, n[2]) };
            }
        });
        listen('hsl', function (value) {
            var n = numbers(value);
            if (n.length >= 3) {
                colorPicker.color.hsl = { h: n[0] % 360, s: Math.min(100, n[1]), l: Math.min(100, n[2]) };
            }
        });
        listen('hsv', function (value) {
            var n = numbers(value);
            if (n.length >= 3) {
                colorPicker.color.hsv = { h: n[0] % 360, s: Math.min(100, n[1]), v: Math.min(100, n[2]) };
            }
        });
        listen('hwb', function (value) {
            var n = numbers(value);
            if (n.length >= 3) {
                colorPicker.color.rgb = convertHWBToRGB(n[0] % 360, Math.min(100, n[1]), Math.min(100, n[2]));
            }
        });
        listen('cmyk', function (value) {
            var n = numbers(value);
            if (n.length >= 4) {
                colorPicker.color.rgb = convertCMYKToRGB(Math.min(100, n[0]), Math.min(100, n[1]), Math.min(100, n[2]), Math.min(100, n[3]));
            }
        });
    })();
</script>
