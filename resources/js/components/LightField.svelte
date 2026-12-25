<script lang="ts">
    /** Red light behind ribbed glass, drawn by the graphics card. Fills its parent; the wave follows the pointer. */
    const VERTEX = `
        attribute vec2 corner;
        void main() { gl_Position = vec4(corner, 0.0, 1.0); }`;

    const FRAGMENT = `
        precision highp float;
        uniform vec2 size;
        uniform float time;
        uniform vec2 pointer;
        uniform float rib;

        float wave(float x) {
            float middle = x - 0.5;
            float lift = pointer.y * 0.16 * exp(-pow((x - pointer.x) * 3.2, 2.0));
            return 0.16 + middle * middle * 1.15
                + 0.05 * sin(x * 5.0 + time * 0.32)
                + 0.03 * sin(x * 11.0 - time * 0.47)
                + lift;
        }

        void main() {
            vec2 at = gl_FragCoord.xy / size;
            float across = gl_FragCoord.x / rib;
            float inside = fract(across);

            // Every rib is a small lens: it shows a wider piece of the light than it covers.
            float seen = (floor(across) + 0.5 + (inside - 0.5) * 3.4) * rib / size.x;
            float above = at.y - wave(seen);

            float body = smoothstep(0.03, -0.32, above);
            float edge = exp(-abs(above) * 15.0);
            float haze = exp(-max(above, 0.0) * 4.6);

            vec3 color = vec3(0.039);
            color += vec3(0.50, 0.035, 0.015) * haze * 0.75;
            color = mix(color, vec3(0.86, 0.11, 0.05), edge * 0.85);
            color += vec3(0.55, 0.24, 0.10) * pow(edge, 3.0);
            color = mix(color, vec3(0.30, 0.02, 0.01), body * 0.8);

            // The glass itself: dark in the groove, a thin shine beside it.
            float light = clamp(haze + edge, 0.0, 1.0);
            color *= mix(1.0, 0.45 + 0.75 * inside, 0.8);
            color += vec3(1.0, 0.35, 0.22) * smoothstep(0.93, 1.0, inside) * 0.16 * light;

            // Fine grain hides the steps between dark shades.
            float grain = fract(sin(dot(gl_FragCoord.xy, vec2(12.9898, 78.233))) * 43758.5453);
            gl_FragColor = vec4(color + (grain - 0.5) * 0.022, 1.0);
        }`;

    /** Runs until the page is left. Without WebGL the CSS background stays. */
    function draw(canvas: HTMLCanvasElement): (() => void) | undefined {
        const gl = canvas.getContext('webgl', {
            alpha: false,
            antialias: false,
        });
        const program = gl?.createProgram();

        if (!gl || !program) {
            return;
        }

        for (const [type, source] of [
            [gl.VERTEX_SHADER, VERTEX],
            [gl.FRAGMENT_SHADER, FRAGMENT],
        ] as const) {
            const shader = gl.createShader(type);

            if (!shader) {
                return;
            }

            gl.shaderSource(shader, source);
            gl.compileShader(shader);
            gl.attachShader(program, shader);
        }

        gl.linkProgram(program);

        if (!gl.getProgramParameter(program, gl.LINK_STATUS)) {
            return;
        }

        gl.useProgram(program);
        gl.bindBuffer(gl.ARRAY_BUFFER, gl.createBuffer());
        gl.bufferData(
            gl.ARRAY_BUFFER,
            new Float32Array([-1, -1, 3, -1, -1, 3]),
            gl.STATIC_DRAW,
        );
        const corner = gl.getAttribLocation(program, 'corner');
        gl.enableVertexAttribArray(corner);
        gl.vertexAttribPointer(corner, 2, gl.FLOAT, false, 0, 0);

        const uniform = (name: string) => gl.getUniformLocation(program, name);
        const [size, time, pointer, rib] = [
            uniform('size'),
            uniform('time'),
            uniform('pointer'),
            uniform('rib'),
        ];
        const still = matchMedia('(prefers-reduced-motion: reduce)');
        const target = { x: 0.5, y: 0 };
        const eased = { ...target };
        let frame = 0;

        const paint = (now: number) => {
            eased.x += (target.x - eased.x) * 0.05;
            eased.y += (target.y - eased.y) * 0.05;
            gl.uniform1f(time, still.matches ? 0 : now / 1000);
            gl.uniform2f(pointer, eased.x, eased.y);
            gl.drawArrays(gl.TRIANGLES, 0, 3);
            frame = still.matches ? 0 : requestAnimationFrame(paint);
        };
        const restart = () => {
            cancelAnimationFrame(frame);
            frame = requestAnimationFrame(paint);
        };
        const follow = (event: PointerEvent) => {
            const box = canvas.getBoundingClientRect();
            target.x = (event.clientX - box.left) / box.width;
            target.y = 1 - (event.clientY - box.top) / box.height;
        };
        const resize = new ResizeObserver(() => {
            // Sharper than 1.5 is not visible in a glow, but costs a phone a lot of battery.
            const ratio = Math.min(devicePixelRatio, 1.5);
            canvas.width = Math.round(canvas.clientWidth * ratio);
            canvas.height = Math.round(canvas.clientHeight * ratio);
            gl.viewport(0, 0, canvas.width, canvas.height);
            gl.uniform2f(size, canvas.width, canvas.height);
            gl.uniform1f(
                rib,
                canvas.width / Math.round(Math.max(9, canvas.clientWidth / 58)),
            );
            restart();
        });

        resize.observe(canvas);
        still.addEventListener('change', restart);
        addEventListener('pointermove', follow);

        return () => {
            cancelAnimationFrame(frame);
            resize.disconnect();
            still.removeEventListener('change', restart);
            removeEventListener('pointermove', follow);
            gl.getExtension('WEBGL_lose_context')?.loseContext();
        };
    }
</script>

<canvas {@attach draw} aria-hidden="true"></canvas>

<style>
    canvas {
        position: absolute;
        inset: 0;
        width: 100%;
        height: 100%;
        background: radial-gradient(
            120% 60% at 50% 110%,
            #dc2300,
            #4a0a04 45%,
            #0a0a0a
        );
    }
</style>
