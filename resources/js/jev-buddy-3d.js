import * as THREE from 'three';

function createRoundedBoxGeometry(width, height, depth, radius, smoothness = 6) {
    const shape = new THREE.Shape();
    const eps = 0.00001;
    const r = radius - eps;
    shape.absarc(eps, eps, eps, -Math.PI / 2, -Math.PI, true);
    shape.absarc(eps, height - r * 2, eps, Math.PI, Math.PI / 2, true);
    shape.absarc(width - r * 2, height - r * 2, eps, Math.PI / 2, 0, true);
    shape.absarc(width - r * 2, eps, eps, 0, -Math.PI / 2, true);

    const geometry = new THREE.ExtrudeGeometry(shape, {
        depth: depth - radius * 2,
        bevelEnabled: true,
        bevelSegments: smoothness * 2,
        steps: 1,
        bevelSize: r,
        bevelThickness: radius,
        curveSegments: smoothness,
    });
    geometry.center();
    return geometry;
}

function mountBuddy(container) {
    if (container.dataset.jevMounted === '1') {
        return;
    }

    const fallback = container.querySelector('[data-jev-fallback]');
    let renderer;
    try {
        renderer = new THREE.WebGLRenderer({ alpha: true, antialias: true });
    } catch {
        return;
    }

    container.dataset.jevMounted = '1';
    const compact = container.dataset.jevCompact === '1';

    renderer.setPixelRatio(Math.min(window.devicePixelRatio || 1, 2));
    renderer.outputColorSpace = THREE.SRGBColorSpace;
    renderer.domElement.className = 'block h-full w-full cursor-grab active:cursor-grabbing select-none touch-none';
    renderer.domElement.setAttribute('aria-hidden', 'true');
    if (fallback) {
        fallback.classList.add('hidden');
    }
    container.appendChild(renderer.domElement);

    const scene = new THREE.Scene();
    const camera = new THREE.PerspectiveCamera(34, 1, 0.1, 50);
    camera.position.set(0, 0.1, compact ? 6.6 : 7.1);

    scene.add(new THREE.AmbientLight(0xffffff, 1.35));
    const keyLight = new THREE.DirectionalLight(0xffffff, 1.35);
    keyLight.position.set(3, 5, 6);
    scene.add(keyLight);
    const rimLight = new THREE.DirectionalLight(0x93c5fd, 0.9);
    rimLight.position.set(-4, -2, 3);
    scene.add(rimLight);

    const root = new THREE.Group();
    scene.add(root);

    // Ground soft shadow disc
    const shadowMat = new THREE.MeshBasicMaterial({
        color: 0x0066cc,
        transparent: true,
        opacity: 0.12,
    });
    const shadowMesh = new THREE.Mesh(new THREE.CircleGeometry(1.15, 32), shadowMat);
    shadowMesh.rotation.x = -Math.PI / 2;
    shadowMesh.scale.set(1.2, 0.45, 1);
    shadowMesh.position.y = -1.78;
    scene.add(shadowMesh);

    let bubbleGroup = null;
    if (!compact) {
        // Subtle orbit ring + floating cute bubbles matching jev-buddy.svg
        const ringGeo = new THREE.TorusGeometry(2.15, 0.018, 12, 64);
        const ringMat = new THREE.MeshBasicMaterial({ color: 0x0066cc, transparent: true, opacity: 0.14 });
        const orbitRing = new THREE.Mesh(ringGeo, ringMat);
        orbitRing.rotation.x = 0.25;
        scene.add(orbitRing);

        const bubbles = [
            { color: 0xbfdbfe, r: 0.17, pos: [-2.05, 1.15, -0.3] },
            { color: 0x93c5fd, r: 0.13, pos: [2.1, -0.85, 0.2] },
            { color: 0x0066cc, r: 0.09, pos: [1.9, 1.1, 0.35] },
        ];
        bubbleGroup = new THREE.Group();
        bubbles.forEach((b) => {
            const m = new THREE.Mesh(
                new THREE.SphereGeometry(b.r, 20, 20),
                new THREE.MeshStandardMaterial({ color: b.color, roughness: 0.3 })
            );
            m.position.set(...b.pos);
            bubbleGroup.add(m);
        });
        root.add(bubbleGroup);
    }

    // Buddy body (squircle cube matching #389BFF -> #0066CC)
    const bodyGroup = new THREE.Group();
    root.add(bodyGroup);

    const bodyGeo = createRoundedBoxGeometry(2.3, 2.3, 1.85, 0.62, 6);
    const bodyMat = new THREE.MeshStandardMaterial({
        color: 0x1982f5,
        roughness: 0.28,
        metalness: 0.05,
    });
    const bodyMesh = new THREE.Mesh(bodyGeo, bodyMat);
    bodyGroup.add(bodyMesh);

    // Top glossy highlight cap
    const glossMesh = new THREE.Mesh(
        new THREE.SphereGeometry(0.55, 24, 16),
        new THREE.MeshBasicMaterial({ color: 0xffffff, transparent: true, opacity: 0.18 })
    );
    glossMesh.scale.set(1.25, 0.32, 0.45);
    glossMesh.rotation.z = -0.14;
    glossMesh.position.set(-0.12, 0.84, 0.76);
    bodyGroup.add(glossMesh);

    // Top Halo + orbiting guard dot
    const haloGroup = new THREE.Group();
    haloGroup.position.set(0, 1.48, 0);
    bodyGroup.add(haloGroup);

    const haloRing = new THREE.Mesh(
        new THREE.TorusGeometry(0.54, 0.06, 16, 48),
        new THREE.MeshStandardMaterial({ color: 0x0066cc, roughness: 0.25 })
    );
    haloRing.rotation.x = Math.PI / 2 - 0.22;
    haloGroup.add(haloRing);

    const haloDot = new THREE.Mesh(
        new THREE.SphereGeometry(0.085, 16, 16),
        new THREE.MeshStandardMaterial({ color: 0x3b82f6, roughness: 0.2 })
    );
    haloDot.position.set(0.7, 0.02, 0);
    haloGroup.add(haloDot);

    // Face features
    const faceZ = 0.94;
    const eyeMat = new THREE.MeshBasicMaterial({ color: 0x0b1f3a });
    const sparkleMat = new THREE.MeshBasicMaterial({ color: 0xffffff });

    function makeEye(sign) {
        const g = new THREE.Group();
        g.position.set(sign * 0.46, 0.12, faceZ);
        const pupil = new THREE.Mesh(new THREE.SphereGeometry(0.14, 20, 20), eyeMat);
        pupil.scale.set(0.95, 1.25, 0.35);
        g.add(pupil);

        const s1 = new THREE.Mesh(new THREE.SphereGeometry(0.045, 12, 12), sparkleMat);
        s1.position.set(0.04, 0.055, 0.045);
        g.add(s1);

        const s2 = new THREE.Mesh(new THREE.SphereGeometry(0.024, 10, 10), sparkleMat);
        s2.position.set(-0.03, -0.045, 0.045);
        g.add(s2);
        return g;
    }

    const leftEye = makeEye(-1);
    const rightEye = makeEye(1);
    bodyGroup.add(leftEye, rightEye);

    // Blush cheeks
    const cheekMat = new THREE.MeshBasicMaterial({ color: 0x93c5fd, transparent: true, opacity: 0.8 });
    [-1, 1].forEach((sign) => {
        const cheek = new THREE.Mesh(new THREE.SphereGeometry(0.15, 16, 16), cheekMat);
        cheek.scale.set(1.15, 0.58, 0.25);
        cheek.position.set(sign * 0.68, -0.14, faceZ - 0.02);
        bodyGroup.add(cheek);
    });

    // Cute smile curve
    const smileCurve = new THREE.QuadraticBezierCurve3(
        new THREE.Vector3(-0.16, -0.15, faceZ),
        new THREE.Vector3(0, -0.31, faceZ + 0.03),
        new THREE.Vector3(0.16, -0.15, faceZ)
    );
    const smileMesh = new THREE.Mesh(
        new THREE.TubeGeometry(smileCurve, 20, 0.032, 10, false),
        eyeMat
    );
    bodyGroup.add(smileMesh);

    // WafGuard 270-deg chest emblem
    const emblemGroup = new THREE.Group();
    emblemGroup.position.set(0, -0.68, faceZ);
    const emblemArc = new THREE.Mesh(
        new THREE.TorusGeometry(0.11, 0.022, 10, 32, Math.PI * 1.5),
        new THREE.MeshBasicMaterial({ color: 0xffffff, transparent: true, opacity: 0.55 })
    );
    emblemArc.rotation.z = Math.PI * 0.5;
    const emblemDot = new THREE.Mesh(
        new THREE.SphereGeometry(0.026, 10, 10),
        new THREE.MeshBasicMaterial({ color: 0xffffff, transparent: true, opacity: 0.6 })
    );
    emblemDot.position.set(0.085, 0.085, 0);
    emblemGroup.add(emblemArc, emblemDot);
    bodyGroup.add(emblemGroup);

    // Cute stubby arms (right arm waves hello!)
    const armGeo = new THREE.CapsuleGeometry(0.17, 0.24, 10, 16);
    const armMat = new THREE.MeshStandardMaterial({ color: 0x1e88ff, roughness: 0.3 });

    const leftArmPivot = new THREE.Group();
    leftArmPivot.position.set(-1.26, -0.1, 0.1);
    const leftArm = new THREE.Mesh(armGeo, armMat);
    leftArm.position.set(-0.12, -0.06, 0);
    leftArm.rotation.z = 0.55;
    leftArmPivot.add(leftArm);
    bodyGroup.add(leftArmPivot);

    const rightArmPivot = new THREE.Group();
    rightArmPivot.position.set(1.24, 0.08, 0.15);
    const rightArm = new THREE.Mesh(armGeo, armMat);
    rightArm.position.set(0.15, 0.14, 0);
    rightArm.rotation.z = -0.7;
    rightArmPivot.add(rightArm);
    bodyGroup.add(rightArmPivot);

    // Interactive state: pointer tracking, drag rotation, and click jump + 360 spin + wave
    let pointerX = 0;
    let pointerY = 0;
    let spinTarget = 0;
    let spinCurrent = 0;
    let dragRotY = 0;
    let dragRotX = 0;
    let isDragging = false;
    let dragMoved = false;
    let lastClientX = 0;
    let lastClientY = 0;
    let jumpVel = 0;
    let jumpOffset = 0;
    let squash = 0;
    let waveUntil = performance.now() + 2800;

    const MAX_JUMP_OFFSET = 0.65;
    const MAX_SPIN_LEAD = Math.PI * 2;
    let lastClickAt = 0;

    const triggerGreeting = () => {
        const now = performance.now();
        waveUntil = now + 2600;

        // Prevent infinite rocket-launch & spin overflow when spam-clicked
        if (now - lastClickAt < 220) {
            return;
        }
        lastClickAt = now;

        if (spinTarget - spinCurrent < MAX_SPIN_LEAD) {
            spinTarget += Math.PI * 2;
        }
        if (jumpOffset < 0.25) {
            jumpVel = 2.4;
            squash = 0.18;
        }
    };

    const canvas = renderer.domElement;

    canvas.addEventListener('pointerdown', (e) => {
        isDragging = true;
        dragMoved = false;
        lastClientX = e.clientX;
        lastClientY = e.clientY;
        canvas.setPointerCapture?.(e.pointerId);
    });

    canvas.addEventListener('pointermove', (e) => {
        const rect = container.getBoundingClientRect();
        if (rect.width && rect.height) {
            pointerX = THREE.MathUtils.clamp(((e.clientX - rect.left) / rect.width) * 2 - 1, -1, 1);
            pointerY = THREE.MathUtils.clamp(((e.clientY - rect.top) / rect.height) * 2 - 1, -1, 1);
        }

        if (isDragging) {
            const dx = e.clientX - lastClientX;
            const dy = e.clientY - lastClientY;
            if (Math.abs(dx) + Math.abs(dy) > 4) {
                dragMoved = true;
            }
            dragRotY += dx * 0.015;
            dragRotX = THREE.MathUtils.clamp(dragRotX + dy * 0.01, -0.55, 0.55);
            lastClientX = e.clientX;
            lastClientY = e.clientY;
        }
    });

    const endDrag = (e) => {
        if (!isDragging) {
            return;
        }
        isDragging = false;
        canvas.releasePointerCapture?.(e.pointerId);
        if (!dragMoved) {
            triggerGreeting();
        }
    };

    canvas.addEventListener('pointerup', endDrag);
    canvas.addEventListener('pointercancel', () => {
        isDragging = false;
    });
    canvas.addEventListener('pointerenter', () => {
        waveUntil = Math.max(waveUntil, performance.now() + 1800);
    });
    canvas.addEventListener('pointerleave', () => {
        pointerX = 0;
        pointerY = 0;
    });

    const resize = () => {
        const w = container.clientWidth || (compact ? 64 : 360);
        const h = container.clientHeight || (compact ? 64 : 315);
        camera.aspect = w / h;
        camera.updateProjectionMatrix();
        renderer.setSize(w, h, false);
    };
    resize();

    const ro = typeof ResizeObserver !== 'undefined' ? new ResizeObserver(resize) : null;
    ro?.observe(container);

    let lastTime = performance.now();

    const animate = (now) => {
        if (!container.isConnected) {
            ro?.disconnect();
            renderer.dispose();
            return;
        }

        const dt = Math.min((now - lastTime) / 1000, 0.05);
        lastTime = now;
        const t = now * 0.001;

        // Cute hop physics on click (clamped so it never leaves camera frame)
        if (jumpOffset > 0 || jumpVel !== 0) {
            jumpOffset = Math.min(MAX_JUMP_OFFSET, jumpOffset + jumpVel * dt);
            if (jumpOffset >= MAX_JUMP_OFFSET && jumpVel > 0) {
                jumpVel = 0;
            }
            jumpVel -= 9.5 * dt;
            if (jumpOffset <= 0) {
                jumpOffset = 0;
                jumpVel = 0;
                squash = -0.14;
            }
        }
        squash = THREE.MathUtils.clamp(THREE.MathUtils.lerp(squash, 0, Math.min(1, dt * 10)), -0.22, 0.22);
        bodyGroup.scale.set(1 - squash * 0.5, 1 + squash, 1 - squash * 0.5);

        // Gentle floating + hop
        const bob = Math.sin(t * 2.5) * 0.15 + jumpOffset;
        bodyGroup.position.y = bob;
        const shadowScale = Math.max(0.55, 1.2 - bob * 0.35);
        shadowMesh.scale.set(shadowScale, shadowScale * 0.38, 1);

        if (bubbleGroup) {
            bubbleGroup.rotation.z = Math.sin(t * 0.7) * 0.08;
            bubbleGroup.position.y = Math.cos(t * 1.8) * 0.08;
        }

        // Smoothly ease 360° click spins + normalize angle so float precision never overflows
        spinCurrent = THREE.MathUtils.lerp(spinCurrent, spinTarget, Math.min(1, dt * 7));
        if (Math.abs(spinTarget - spinCurrent) < 0.001 && spinCurrent > Math.PI * 2) {
            const fullTurns = Math.floor(spinCurrent / (Math.PI * 2)) * Math.PI * 2;
            spinCurrent -= fullTurns;
            spinTarget -= fullTurns;
            bodyGroup.rotation.y -= fullTurns;
        }
        if (!isDragging) {
            dragRotY = THREE.MathUtils.lerp(dragRotY, 0, Math.min(1, dt * 2.2));
            dragRotX = THREE.MathUtils.lerp(dragRotX, 0, Math.min(1, dt * 3));
        }

        const autoTurn = Math.sin(t * 1.3) * 0.45;
        const targetY = autoTurn + pointerX * 0.48 + spinCurrent + dragRotY;
        const targetX = Math.cos(t * 1.6) * 0.07 + pointerY * 0.25 + dragRotX;
        const targetZ = Math.sin(t * 1.3) * 0.07;

        bodyGroup.rotation.y = THREE.MathUtils.lerp(bodyGroup.rotation.y, targetY, 0.18);
        bodyGroup.rotation.x = THREE.MathUtils.lerp(bodyGroup.rotation.x, targetX, 0.16);
        bodyGroup.rotation.z = THREE.MathUtils.lerp(bodyGroup.rotation.z, targetZ, 0.14);

        // Halo spin
        haloGroup.rotation.y = t * 2.1;
        haloGroup.position.y = 1.48 + Math.sin(t * 3.2) * 0.04;

        // Periodic cute wave greeting (every ~5s or on hover/click)
        const periodicWave = (t % 5.2) < 2.0;
        const isWaving = now < waveUntil || periodicWave;
        const targetWave = isWaving ? 0.65 + Math.sin(t * 14) * 0.5 : Math.sin(t * 2.2) * 0.1;
        rightArmPivot.rotation.z = THREE.MathUtils.lerp(rightArmPivot.rotation.z, targetWave, 0.25);
        leftArmPivot.rotation.z = Math.sin(t * 2.2 + 1.2) * 0.12 - jumpOffset * 0.4;

        // Cute eye blink every ~3.4s
        const blinkCycle = t % 3.4;
        const blinkScale = blinkCycle > 3.24 ? 0.1 : 1;
        leftEye.scale.y = THREE.MathUtils.lerp(leftEye.scale.y, blinkScale, 0.48);
        rightEye.scale.y = leftEye.scale.y;

        renderer.render(scene, camera);
        requestAnimationFrame(animate);
    };

    requestAnimationFrame(animate);
}

export function initJevBuddy3D() {
    document.querySelectorAll('[data-jev-buddy-3d]').forEach(mountBuddy);
}
