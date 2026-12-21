/*
 * Control de Finanzas - Efectos de movimiento comunes (C1).
 *
 * - Aparición escalonada de tarjetas, tablas y formularios al entrar en pantalla.
 * - Las cifras de las tarjetas (saldo, ingresos, gastos, balance...) cuentan hasta su valor.
 * - Las barras de progreso crecen desde cero.
 *
 * No cambia datos ni la lógica de ninguna vista. Si el usuario tiene activado
 * "Reducir movimiento" o el navegador no admite IntersectionObserver, no hace nada.
 */
(function () {
    'use strict';

    var reducir = window.matchMedia ? window.matchMedia('(prefers-reduced-motion: reduce)') : null;
    if ((reducir && reducir.matches) || !('IntersectionObserver' in window)) {
        return;
    }

    document.documentElement.classList.add('cf-motion');

    // Bloques que aparecen al hacer scroll (solo los de primer nivel, sin repetir anidados).
    var SELECTOR_BLOQUES = [
        '.card',
        '.table-responsive',
        '.list-group',
        '.cf-search-panel',
        '.cf-page-header',
        '.cf-form-page-header',
        '.cf-form-section',
        '.grid-view'
    ].join(',');

    // Tarjetas cuyas cifras cuentan hasta su valor.
    var SELECTOR_CIFRAS = [
        '.cf-panel-kpi .fs-4',
        '.cf-panel-kpi .fs-3',
        '.cf-cuenta-metrica .fs-4',
        '.cf-cuenta-metrica .fs-3',
        '.cf-informe-kpi .fs-4',
        '.cf-informe-kpi .fs-3',
        '.cf-home-balance strong',
        '.cf-home-stat strong.importe-ingreso',
        '.cf-home-stat strong.importe-gasto'
    ].join(',');

    var MAX_BLOQUES = 40;

    function dentroDeModal(el) {
        return !!el.closest('.modal, .offcanvas, dialog, .dropdown-menu');
    }

    /* ---------- 1. Aparición escalonada ---------- */

    function prepararBloques(main) {
        var todos = Array.prototype.slice.call(main.querySelectorAll(SELECTOR_BLOQUES));
        var elegidos = [];

        todos.forEach(function (el) {
            if (elegidos.length >= MAX_BLOQUES || dentroDeModal(el)) {
                return;
            }
            var padre = el.parentElement ? el.parentElement.closest(SELECTOR_BLOQUES) : null;
            if (padre && main.contains(padre)) {
                return; // ya se anima su contenedor
            }
            elegidos.push(el);
        });

        var observador = new IntersectionObserver(function (entradas) {
            var orden = 0;
            entradas.forEach(function (entrada) {
                if (!entrada.isIntersecting) {
                    return;
                }
                var el = entrada.target;
                el.style.setProperty('--cf-retraso', Math.min(orden, 6) * 70 + 'ms');
                orden++;
                el.classList.add('cf-visible');
                observador.unobserve(el);
            });
        }, { rootMargin: '0px 0px -40px 0px', threshold: 0.05 });

        elegidos.forEach(function (el) {
            el.classList.add('cf-revelar');
            observador.observe(el);
        });

        return elegidos;
    }

    /* ---------- 2. Cifras que cuentan ---------- */

    // Formato español: 1.234,56 (punto de miles siempre, coma decimal).
    function formatear(valor, decimales) {
        var negativo = valor < 0;
        var partes = Math.abs(valor).toFixed(decimales).split('.');
        partes[0] = partes[0].replace(/\B(?=(\d{3})+(?!\d))/g, '.');
        return (negativo ? '-' : '') + partes.join(',');
    }

    function prepararCifra(el) {
        var texto = el.textContent;
        var m = texto.match(/-?\d{1,3}(?:\.\d{3})*(?:,\d+)?|-?\d+(?:,\d+)?/);
        if (!m) {
            return null;
        }
        var numero = parseFloat(m[0].replace(/\./g, '').replace(',', '.'));
        if (!isFinite(numero) || numero === 0) {
            return null;
        }
        var decimales = (m[0].split(',')[1] || '').length;
        return {
            el: el,
            original: texto,
            antes: texto.slice(0, m.index),
            despues: texto.slice(m.index + m[0].length),
            numero: numero,
            decimales: decimales
        };
    }

    function contar(c) {
        var inicio = null;
        var duracion = 900;

        function paso(t) {
            if (inicio === null) {
                inicio = t;
            }
            var k = Math.min(1, (t - inicio) / duracion);
            var suave = 1 - Math.pow(1 - k, 3);
            if (k < 1 && !(reducir && reducir.matches)) {
                c.el.textContent = c.antes + formatear(c.numero * suave, c.decimales) + c.despues;
                requestAnimationFrame(paso);
            } else {
                c.el.textContent = c.original; // siempre termina con el texto exacto del servidor
            }
        }
        requestAnimationFrame(paso);
    }

    function prepararCifras(main) {
        var cifras = Array.prototype.slice.call(main.querySelectorAll(SELECTOR_CIFRAS))
            .map(prepararCifra)
            .filter(Boolean);

        var observador = new IntersectionObserver(function (entradas) {
            entradas.forEach(function (entrada) {
                if (!entrada.isIntersecting) {
                    return;
                }
                var c = cifras.filter(function (x) { return x.el === entrada.target; })[0];
                if (c) {
                    contar(c);
                }
                observador.unobserve(entrada.target);
            });
        }, { threshold: 0.4 });

        cifras.forEach(function (c) {
            observador.observe(c.el);
        });
    }

    /* ---------- 3. Barras de progreso ---------- */

    function prepararBarras(main) {
        var barras = Array.prototype.slice.call(main.querySelectorAll('.progress-bar'))
            .filter(function (b) { return b.style.width && !dentroDeModal(b); });

        // Se observa el contenedor (.progress), porque una barra al 0 % no ocupa espacio
        // y el navegador nunca la consideraría visible.
        var observador = new IntersectionObserver(function (entradas) {
            entradas.forEach(function (entrada) {
                if (!entrada.isIntersecting) {
                    return;
                }
                var contenedor = entrada.target;
                Array.prototype.forEach.call(contenedor.querySelectorAll('.progress-bar[data-cf-ancho]'), function (b) {
                    setTimeout(function () {
                        b.style.width = b.getAttribute('data-cf-ancho');
                    }, 120);
                });
                observador.unobserve(contenedor);
            });
        }, { threshold: 0.1 });

        barras.forEach(function (b) {
            b.setAttribute('data-cf-ancho', b.style.width);
            b.style.width = '0%';
            observador.observe(b.parentElement || b);
        });
    }

    /* ---------- 4. Portada: resumen que se repite, borde que sigue al cursor y regla 50/30/20 ---------- */

    function repetirAlVerse(el, clase, cada) {
        var visible = false;
        var temporizador = null;

        function lanzar() {
            el.classList.remove(clase);
            void el.offsetWidth; // reinicia la animación
            el.classList.add(clase);
        }

        new IntersectionObserver(function (entradas) {
            visible = entradas[0].isIntersecting;
            if (visible && !temporizador) {
                lanzar();
                if (cada) {
                    temporizador = setInterval(function () {
                        if (visible && !(reducir && reducir.matches) && !document.hidden) {
                            lanzar();
                        }
                    }, cada);
                }
            }
        }, { threshold: 0.3 }).observe(el);
    }

    function prepararPortada(main) {
        // Resumen financiero de ejemplo: barras que crecen cada 9 s mientras se ve
        Array.prototype.forEach.call(main.querySelectorAll('.cf-home-preview'), function (p) {
            Array.prototype.forEach.call(p.querySelectorAll('svg rect'), function (r, i) {
                r.style.setProperty('--cf-i', i);
            });
            repetirAlVerse(p, 'cf-preview-animar', 9000);
        });

        // Regla 50/30/20: los tres tramos se llenan uno tras otro
        Array.prototype.forEach.call(main.querySelectorAll('.cf-home-rule'), function (r) {
            Array.prototype.forEach.call(r.children, function (s, i) {
                s.style.setProperty('--cf-i', i);
            });
            repetirAlVerse(r, 'cf-regla-animar', 0);
        });

        // Accesos rápidos: el brillo del borde sigue al cursor
        var tarjetas = main.querySelectorAll('.cf-home a.card, .cf-home-card');
        Array.prototype.forEach.call(tarjetas, function (t) {
            t.addEventListener('pointermove', function (e) {
                var caja = t.getBoundingClientRect();
                t.style.setProperty('--cf-x', (e.clientX - caja.left) + 'px');
                t.style.setProperty('--cf-y', (e.clientY - caja.top) + 'px');
            });
        });
    }

    /* ---------- Botón "Iniciar sesión" de la portada: efecto imán ---------- */

    function prepararBotonIman(main) {
        Array.prototype.forEach.call(main.querySelectorAll('.cf-home-hero .btn-link'), function (boton) {
            boton.addEventListener('pointermove', function (e) {
                var caja = boton.getBoundingClientRect();
                var x = (e.clientX - caja.left - caja.width / 2) * 0.18;
                var y = (e.clientY - caja.top - caja.height / 2) * 0.3;
                boton.style.setProperty('--cf-mx', x.toFixed(1) + 'px');
                boton.style.setProperty('--cf-my', y.toFixed(1) + 'px');
            });
            boton.addEventListener('pointerleave', function () {
                boton.style.setProperty('--cf-mx', '0px');
                boton.style.setProperty('--cf-my', '0px');
            });
        });
    }

    /* ---------- Títulos grandes: palabra a palabra ---------- */

    function partirEnPalabras(nodo, contador) {
        Array.prototype.slice.call(nodo.childNodes).forEach(function (hijo) {
            if (hijo.nodeType === 3) {
                var trozos = hijo.textContent.split(/(\s+)/);
                if (!hijo.textContent.trim()) {
                    return;
                }
                var frag = document.createDocumentFragment();
                trozos.forEach(function (t) {
                    if (!t) {
                        return;
                    }
                    if (/^\s+$/.test(t)) {
                        frag.appendChild(document.createTextNode(t));
                        return;
                    }
                    // Etiqueta propia: así no le afectan reglas como ".titulo span { color }".
                    var span = document.createElement('cf-palabra');
                    span.className = 'cf-palabra';
                    span.style.setProperty('--cf-i', contador.n++);
                    span.textContent = t;
                    frag.appendChild(span);
                });
                nodo.replaceChild(frag, hijo);
            } else if (hijo.nodeType === 1 && /^(SPAN|EM|STRONG|B|I|MARK|SMALL)$/.test(hijo.tagName) &&
                    !hijo.querySelector('svg, img') && hijo.tagName !== 'CF-PALABRA' &&
                    !hijo.classList.contains('bi')) {
                partirEnPalabras(hijo, contador); // respeta el color de los <span>
            }
        });
    }

    function buscarSubtitulo(titulo) {
        var sig = titulo.nextElementSibling;
        if (sig && sig.tagName === 'P' && sig.textContent.trim().length > 15) {
            return sig;
        }
        return null;
    }

    function prepararTitulos(main) {
        var titulos = Array.prototype.filter.call(
            main.querySelectorAll('h1, h2, .display-1, .display-2, .display-3, .display-4, .display-5, .display-6'),
            function (t) {
                return !t.closest('.modal, table, .cf-home-preview, .card-body .card') &&
                    t.textContent.trim().length > 1 && t.textContent.trim().length < 140;
            }
        ).slice(0, 30);

        titulos.forEach(function (titulo) {
            var contador = { n: 0 };
            partirEnPalabras(titulo, contador);
            if (!contador.n) {
                return;
            }
            titulo.classList.add('cf-titulo-partido');
            var sub = buscarSubtitulo(titulo);
            if (sub) {
                sub.classList.add('cf-subtitulo');
                sub.style.setProperty('--cf-retraso', (Math.min(contador.n, 12) * 55 + 180) + 'ms');
            }
            new IntersectionObserver(function (entradas, obs) {
                if (!entradas[0].isIntersecting) {
                    return;
                }
                titulo.classList.add('cf-titulo-visible');
                if (sub) {
                    sub.classList.add('cf-subtitulo-visible');
                }
                obs.disconnect();
            }, { threshold: 0.2 }).observe(titulo);
        });
    }

    /* ---------- Gráfico de barras (registro): crecen en bucle ---------- */

    function prepararBarrasLogin(svg, NS) {
        var barras = Array.prototype.filter.call(svg.querySelectorAll('rect'), function (r) {
            return parseFloat(r.getAttribute('height') || '0') > 0;
        });
        if (!barras.length) {
            return;
        }
        barras.forEach(function (r, i) {
            r.classList.add('cf-barra-viva');
            r.style.setProperty('--cf-t', (i * 0.22).toFixed(2) + 's');
        });
        // Punto dorado que aparece encima de la barra más alta
        var ultima = barras[barras.length - 1];
        var punto = document.createElementNS(NS, 'circle');
        punto.setAttribute('cx', parseFloat(ultima.getAttribute('x')) + parseFloat(ultima.getAttribute('width')) / 2);
        punto.setAttribute('cy', Math.max(5, parseFloat(ultima.getAttribute('y')) - 2));
        punto.setAttribute('r', '5');
        punto.setAttribute('fill', '#f1c675');
        punto.setAttribute('class', 'cf-punto-final');
        svg.appendChild(punto);
    }

    /* ---------- Gráfico del login: animación en bucle ---------- */

    function prepararGraficoLogin(main) {
        var NS = 'http://www.w3.org/2000/svg';
        Array.prototype.forEach.call(main.querySelectorAll('.cf-login-chart svg'), function (svg) {
            var linea = null;
            var area = null;
            Array.prototype.forEach.call(svg.querySelectorAll(':scope > path'), function (p) {
                if (p.getAttribute('fill') === 'none' && p.getAttribute('stroke')) {
                    linea = p;
                } else if (p.getAttribute('fill')) {
                    area = p;
                }
            });
            if (!linea) {
                prepararBarrasLogin(svg, NS);
                return;
            }
            var ancho = (svg.viewBox && svg.viewBox.baseVal && svg.viewBox.baseVal.width) || 300;

            linea.setAttribute('pathLength', '1');
            linea.classList.add('cf-linea-viva');
            if (area) {
                area.classList.add('cf-area-viva');
            }
            // Cada punto aparece cuando la línea llega a él (la línea tarda 2,7 s).
            Array.prototype.forEach.call(svg.querySelectorAll('circle'), function (c) {
                var x = parseFloat(c.getAttribute('cx') || '0');
                c.classList.add('cf-punto-vivo');
                c.style.setProperty('--cf-t', (x / ancho * 2.7).toFixed(2) + 's');
            });

            // Punto dorado que recorre la línea mientras se dibuja.
            var cometa = document.createElementNS(NS, 'circle');
            cometa.setAttribute('r', '5');
            cometa.setAttribute('fill', '#f1c675');
            cometa.setAttribute('class', 'cf-cometa');
            var mov = document.createElementNS(NS, 'animateMotion');
            mov.setAttribute('path', linea.getAttribute('d'));
            mov.setAttribute('dur', '6s');
            mov.setAttribute('repeatCount', 'indefinite');
            mov.setAttribute('calcMode', 'linear');
            mov.setAttribute('keyPoints', '0;1;1');
            mov.setAttribute('keyTimes', '0;0.45;1');
            mov.setAttribute('begin', 'indefinite');
            cometa.appendChild(mov);
            svg.appendChild(cometa);
            if (mov.beginElement) {
                mov.beginElement();
            }
        });
    }

    /* ---------- 5. Ilustraciones SVG: monedas, chispas, órbitas, donuts y barras ---------- */

    var DORADOS = ['#d99b26', '#f7c95c', '#ffd57a', '#e3b04b', '#f1c675'];

    function numero(el, attr) {
        return parseFloat(el.getAttribute(attr) || '0');
    }

    function marcarMonedas(svg) {
        var monedas = [];
        Array.prototype.forEach.call(svg.querySelectorAll('text'), function (t) {
            if (t.textContent.trim() !== '€') {
                return;
            }
            var padre = t.parentNode;
            if (padre && padre.tagName && padre.tagName.toLowerCase() === 'g' && padre !== svg) {
                monedas.push(padre);
                return;
            }
            // Moneda suelta: se agrupan el € y los círculos dorados que lo rodean.
            var tx = numero(t, 'x');
            var ty = numero(t, 'y');
            var circulos = Array.prototype.filter.call(svg.querySelectorAll('circle'), function (c) {
                var relleno = (c.getAttribute('fill') || '').toLowerCase();
                return DORADOS.indexOf(relleno) !== -1 &&
                    Math.abs(numero(c, 'cx') - tx) < 30 && Math.abs(numero(c, 'cy') - ty) < 30;
            });
            if (!circulos.length) {
                return;
            }
            var g = document.createElementNS('http://www.w3.org/2000/svg', 'g');
            circulos[0].parentNode.insertBefore(g, circulos[0]);
            circulos.forEach(function (c) { g.appendChild(c); });
            g.appendChild(t);
            monedas.push(g);
        });
        monedas.forEach(function (m, i) {
            m.classList.add('cf-moneda');
            m.style.setProperty('--cf-i', i);
        });
    }

    function marcarDecoracion(svg) {
        var i = 0;
        Array.prototype.forEach.call(svg.querySelectorAll('circle'), function (c) {
            if (c.closest('.cf-moneda')) {
                return;
            }
            var dash = c.getAttribute('stroke-dasharray');
            if (dash) {
                var primero = parseFloat(dash);
                if (primero <= 6) {
                    c.classList.add('cf-orbita'); // círculo punteado
                } else {
                    c.setAttribute('data-cf-dash', dash); // tramo de un donut
                }
                return;
            }
            if (numero(c, 'r') > 0 && numero(c, 'r') <= 5) {
                c.classList.add('cf-chispa');
                c.style.setProperty('--cf-i', i++);
            }
        });
        // Barras horizontales finas (leyendas de las ilustraciones)
        var j = 0;
        Array.prototype.forEach.call(svg.querySelectorAll('rect'), function (r) {
            var w = numero(r, 'width');
            var h = numero(r, 'height');
            if (h > 0 && h <= 12 && w >= 3 * h) {
                r.classList.add('cf-barra-h');
                r.style.setProperty('--cf-i', j++);
            }
        });
    }

    function dibujarDonuts(svg) {
        Array.prototype.forEach.call(svg.querySelectorAll('circle[data-cf-dash]'), function (c, i) {
            var final = c.getAttribute('data-cf-dash');
            var total = final.split(/[\s,]+/).reduce(function (a, b) { return a + (parseFloat(b) || 0); }, 0);
            if (c.animate) {
                c.animate(
                    [{ strokeDasharray: '0 ' + total }, { strokeDasharray: final }],
                    { duration: 900, delay: i * 180, easing: 'cubic-bezier(.2,.7,.2,1)', fill: 'backwards' }
                );
            }
        });
    }

    function prepararIlustraciones(main) {
        Array.prototype.forEach.call(main.querySelectorAll('svg'), function (svg) {
            if (svg.querySelectorAll('*').length < 8 || svg.closest('.cf-home-preview, .cf-login-chart')) {
                return; // iconos pequeños y el resumen de la portada (ya animado)
            }
            marcarMonedas(svg);
            marcarDecoracion(svg);
            var contenedor = svg.parentElement || svg;
            new IntersectionObserver(function (entradas, obs) {
                if (!entradas[0].isIntersecting) {
                    return;
                }
                contenedor.classList.add('cf-ilustracion-animar');
                dibujarDonuts(svg);
                obs.disconnect();
            }, { threshold: 0.3 }).observe(contenedor);
        });
    }

    /* ---------- 6. Gráficos Chart.js: se dibujan al llegar a ellos ---------- */

    function prepararGraficos(main) {
        var lienzos = main.querySelectorAll('canvas');
        if (!lienzos.length) {
            return;
        }
        Array.prototype.forEach.call(lienzos, function (lienzo) {
            var primeraVez = true;
            var obs = new IntersectionObserver(function (entradas) {
                var visible = entradas[0].isIntersecting;
                if (primeraVez) {
                    primeraVez = false;
                    if (visible) {
                        obs.disconnect(); // ya se ve al cargar: Chart.js lo anima solo
                    }
                    return;
                }
                if (!visible) {
                    return;
                }
                var grafico = (window.Chart && window.Chart.getChart) ? window.Chart.getChart(lienzo) : null;
                if (grafico) {
                    grafico.reset();
                    grafico.update();
                }
                obs.disconnect();
            }, { threshold: 0.3 });
            obs.observe(lienzo);
        });
    }

    /* ---------- Arranque ---------- */

    function iniciar() {
        var main = document.querySelector('main') || document.body;
        var bloques = prepararBloques(main);
        prepararCifras(main);
        prepararBarras(main);
        prepararPortada(main);
        prepararIlustraciones(main);
        prepararBotonIman(main);
        prepararGraficoLogin(main);
        prepararTitulos(main);
        prepararGraficos(main);

        // Si el usuario activa "Reducir movimiento" con la página abierta, se muestra todo al momento.
        if (reducir && reducir.addEventListener) {
            reducir.addEventListener('change', function (e) {
                if (!e.matches) {
                    return;
                }
                bloques.forEach(function (el) { el.classList.add('cf-visible'); });
                Array.prototype.forEach.call(main.querySelectorAll('.progress-bar[data-cf-ancho]'), function (b) {
                    b.style.width = b.getAttribute('data-cf-ancho');
                });
            });
        }
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', iniciar);
    } else {
        iniciar();
    }
}());
