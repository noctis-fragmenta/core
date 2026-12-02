<!DOCTYPE html>
<html lang="en">
	<head>
	<meta charset="UTF-8">
	<meta name="viewport" content="width=device-width, initial-scale=1.0">
	<title>Noctis Fragmenta</title>
	<link rel="preconnect" href="https://fonts.googleapis.com">
	<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
	<link href="https://fonts.googleapis.com/css2?family=Cinzel:wght@400;600&family=Space+Grotesk:wght@400;500;600&display=swap" rel="stylesheet">
	<style>
	  :root{
		--void: #0a0713;
		--void-deep: #050308;
		--crystal-violet: #9d5cff;
		--crystal-violet-deep: #6d2fd6;
		--crystal-cyan: #49e0d2;
		--arc-gold: #c9a35f;
		--text: #e9e6f5;
		--text-dim: #7a729c;
	  }

	  *{box-sizing:border-box; margin:0; padding:0;}

	 html, body {
		  background-image: url('/media/background.png');
		  background-size: cover;
		  background-position: center;
		  background-attachment: fixed;
		}

	  .nf-stage{
		position: relative;
		height: 280vh;
	  }

	  .nf-pin{
		position: sticky;
		top: 0;
		height: 100vh;
		width: 100%;
		overflow: hidden;
		display: flex;
		align-items: center;
		justify-content: center;
		background:
		  radial-gradient(ellipse at 50% 40%, rgba(157,92,255,0.16), transparent 65%),
		  radial-gradient(ellipse at 50% 100%, rgba(109,47,214,0.10), transparent 55%);
	  }

	  canvas#nf-crystal{
		position: absolute;
		inset: 0;
		width: 100%;
		height: 100%;
		display: block;
		z-index: 1;
		pointer-events: none;
	  }

	  .nf-hero{
		position: relative;
		z-index: 3;
		display: flex;
		flex-direction: column;
		align-items: center;
		text-align: center;
		padding: 0 24px;
	  }

	  .nf-logo{
		width: min(800px, 90vw);
		filter: drop-shadow(0 0 28px rgba(139,107,255,0.35));
		user-select: none;
		-webkit-user-drag: none;
	  }

	  .nf-logo-text{
		font-family: 'Cinzel', serif;
		font-weight: 600;
		font-size: clamp(2.2rem, 6vw, 4.2rem);
		letter-spacing: 0.08em;
		line-height: 1.05;
		background: linear-gradient(180deg, #f2eaff 0%, #c19bff 40%, var(--crystal-violet) 75%, var(--crystal-violet-deep) 100%);
		-webkit-background-clip: text;
		background-clip: text;
		color: transparent;
		filter: drop-shadow(0 0 26px rgba(157,92,255,0.45));
	  }

	  .nf-tagline{
		margin-top: 18px;
		font-family: 'Cinzel', serif;
		font-size: 0.78rem;
		letter-spacing: 0.32em;
		text-transform: uppercase;
		color: var(--text-dim);
	  }

	  .nf-terminal{
		margin-top: 46px;
		opacity: 0;
		transform: translateY(18px) scale(0.94);
		will-change: opacity, transform;
		pointer-events: none;
	  }

		.nf-facet{
			position: relative;
			padding: 26px 40px 30px;
			isolation: isolate;
		}

		.nf-facet::after{
			content: "";
			position: absolute;
			inset: 0;
			z-index: -1;
			pointer-events: none;
			clip-path: polygon(6% 0%, 94% 0%, 100% 30%, 100% 100%, 0% 100%, 0% 30%);
			background: linear-gradient(180deg, rgba(26,17,41,0.92), rgba(12,8,20,0.95));
			border: 1px solid rgba(157,92,255,0.3);
		}

	  .nf-facet::before{
		content:"";
		position:absolute;
		top:0; left:6%; right:6%; height:1px;
		z-index: 1;
		pointer-events: none;
		background: linear-gradient(90deg, transparent, var(--crystal-violet), var(--crystal-cyan), var(--crystal-violet), transparent);
		opacity: 0.75;
	  }

	  .nf-facet-label{
		display:block;
		font-family: 'Cinzel', serif;
		font-size: 0.66rem;
		letter-spacing: 0.28em;
		text-transform: uppercase;
		color: var(--crystal-cyan);
		margin-bottom: 18px;
		text-align: center;
	  }

	  .nf-actions{
		display: flex;
		gap: 14px;
	  }

	  .nf-btn{
		font-family: 'Space Grotesk', sans-serif;
		font-size: 0.92rem;
		font-weight: 500;
		letter-spacing: 0.02em;
		padding: 13px 28px;
		border-radius: 2px;
		cursor: pointer;
		border: 1px solid transparent;
		transition: transform 0.18s ease, box-shadow 0.18s ease, background 0.18s ease;
	  }

	  .nf-btn-primary{
		background: linear-gradient(135deg, var(--crystal-violet), #6a4de0);
		color: #fff;
		box-shadow: 0 0 0 rgba(139,107,255,0);
	  }
	  .nf-btn-primary:hover{
		box-shadow: 0 0 24px rgba(139,107,255,0.55);
		transform: translateY(-1px);
	  }

	  .nf-btn-secondary{
		background: transparent;
		border-color: rgba(233,230,245,0.25);
		color: var(--text);
	  }
	  .nf-btn-secondary:hover{
		border-color: var(--crystal-cyan);
		color: var(--crystal-cyan);
	  }

	  .nf-scroll-hint{
		position: absolute;
		bottom: 34px;
		left: 50%;
		transform: translateX(-50%);
		z-index: 3;
		font-family: 'Cinzel', serif;
		font-size: 0.92rem;
		letter-spacing: 0.3em;
		text-transform: uppercase;
		color: var(--text);
  		text-shadow: 0 0 10px rgba(0,0,0,0.8), 0 0 4px rgba(0,0,0,0.9);
		display: flex;
		flex-direction: column;
		align-items: center;
		gap: 10px;
	  }

	  .nf-scroll-hint span.line{
		width: 1px;
		height: 26px;
		background: linear-gradient(180deg, var(--crystal-cyan), transparent);
		animation: nf-hint-pulse 1.8s ease-in-out infinite;
	  }

	  @keyframes nf-hint-pulse{
		0%, 100%{ opacity: 0.25; }
		50%{ opacity: 1; }
	  }

	  @media (prefers-reduced-motion: reduce){
		.nf-terminal{ transition: none; }
		.nf-scroll-hint span.line{ animation: none; }
	  }

	  @media (max-width: 560px){
		.nf-facet{ padding: 22px 22px 26px; }
		.nf-actions{ flex-direction: column; width: 220px; }
	  }
		.nf-dropdown {
		   position: relative;
		   display: inline-block;
		}

		.nf-dropdown-menu {
		   display: none;
		   position: absolute;
		   top: calc(100% + 6px);
		   left: 0;
		   min-width: 100%;
		   z-index: 100;
		   background: #1a1a1a;           /* match your theme */
		   border: 1px solid rgba(255,255,255,0.15);
		   border-radius: 6px;
		   overflow: hidden;
		}

		.nf-dropdown.open .nf-dropdown-menu {
		   display: block;
		}

		.nf-dropdown-item {
		   display: block;
		   width: 100%;
		   padding: 10px 16px;
		   background: none;
		   border: none;
		   color: white;
		   font-family: 'Space Grotesk', sans-serif;
	       font-weight: 600;
		   text-align: left;
		   white-space: nowrap;
		   cursor: pointer;
		}

		.nf-dropdown-item:hover {
		   background: rgba(255,255,255,0.1);
		}
	</style>
	</head>
	<body>

	<div class="nf-stage" id="nf-stage">
		<div class="nf-pin">
		<canvas id="nf-crystal"></canvas>

			<div class="nf-hero">
				<img class="nf-logo" src="/media/nflogo.png" alt="Noctis Fragmenta">
				<div class="nf-terminal" id="nf-terminal">
					<div class="nf-facet">
						<span class="nf-facet-label">ARC Access Terminal</span>
						<div class="nf-actions">
							<button class="nf-btn nf-btn-primary" id="nf-login-btn">Enter</button>
							<div class="nf-dropdown">
								<button class="nf-btn nf-btn-secondary" id="nf-info-btn"
									aria-haspopup="true" aria-expanded="false">More Info ▾</button>
								<div class="nf-dropdown-menu" id="nf-info-menu" role="menu">
									<button class="nf-dropdown-item" id="nf-option-1" role="menuitem">Introduction</button>
									<button class="nf-dropdown-item" id="nf-option-2" role="menuitem">Information</button>
								</div>
							</div>
						</div>
					</div>
				</div>
			</div>

		<div class="nf-scroll-hint" id="nf-scroll-hint">
		  <span>Scroll</span>
		  <span class="line"></span>
		</div>
	  </div>
	</div>

	<script type="importmap">
	{
	  "imports": {
		"three": "https://unpkg.com/three@0.160.0/build/three.module.js"
	  }
	}
	</script>

	<script type="module">
	import * as THREE from 'three';

	const stage = document.getElementById('nf-stage');
	const terminal = document.getElementById('nf-terminal');
	const hint = document.getElementById('nf-scroll-hint');
	const devbypass 	  = '?dev_bypass=letmein'; // Change to '' to remove the Dev Bypass
	const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

	// ---------- Renderer ----------
	const canvas = document.getElementById('nf-crystal');
	const renderer = new THREE.WebGLRenderer({
	  canvas,
	  antialias: true,
	  alpha: true,
	});
	renderer.setPixelRatio(Math.min(window.devicePixelRatio || 1, 2));
	renderer.setSize(window.innerWidth, window.innerHeight);

	// ---------- Scene / camera ----------
	const scene = new THREE.Scene();
	const camera = new THREE.PerspectiveCamera(45, window.innerWidth / window.innerHeight, 0.1, 100);
	camera.position.set(0, 0, 9);

	// ---------- Lights ----------
	scene.add(new THREE.AmbientLight(0x332255, 1.2));
	const keyLight = new THREE.DirectionalLight(0xccaaff, 2.5);
	keyLight.position.set(5, 8, 6);
	scene.add(keyLight);
	const rimLight = new THREE.DirectionalLight(0x7a3cff, 3.0);
	rimLight.position.set(-6, -3, -4);
	scene.add(rimLight);
	const fillLight = new THREE.PointLight(0x9d6bff, 60, 30);
	fillLight.position.set(0, 0, 4);
	scene.add(fillLight);

	// ---------- Crystal geometry (pure bipyramid) ----------
	const SIDES = 8;
	const APEX_HEIGHT = 2.2;
	const RADIUS = 1.2;

	const equator = [];
	for (let i = 0; i < SIDES; i++) {
	  const a = (i / SIDES) * Math.PI * 2;
	  equator.push(new THREE.Vector3(Math.cos(a) * RADIUS, 0, Math.sin(a) * RADIUS));
	}
	const topApex = new THREE.Vector3(0, APEX_HEIGHT, 0);
	const bottomApex = new THREE.Vector3(0, -APEX_HEIGHT, 0);

	const baseFaces = [];
	for (let i = 0; i < SIDES; i++) {
	  const a = equator[i];
	  const b = equator[(i + 1) % SIDES];
	  baseFaces.push([a.clone(), b.clone(), topApex.clone()]);
	  baseFaces.push([a.clone(), b.clone(), bottomApex.clone()]);
	}

	// Subdivide each base face into 3 -> 36 shards total.
	const faces = [];
	baseFaces.forEach((tri) => {
	  const centroid = new THREE.Vector3()
		.add(tri[0]).add(tri[1]).add(tri[2]).divideScalar(3);
	  faces.push([tri[0].clone(), tri[1].clone(), centroid.clone()]);
	  faces.push([tri[1].clone(), tri[2].clone(), centroid.clone()]);
	  faces.push([tri[2].clone(), tri[0].clone(), centroid.clone()]);
	});

	// ---------- Crystal group ----------
	const crystalGroup = new THREE.Group();
	scene.add(crystalGroup);

	const shards = [];
	const baseMaterial = new THREE.MeshStandardMaterial({
	  color: 0x9a5cff,
	  emissive: 0x3a1070,
	  emissiveIntensity: 0.6,
	  metalness: 0.15,
	  roughness: 0.15,
	  flatShading: true,
	  side: THREE.DoubleSide,
	  transparent: true,
	  opacity: 0.6,
	  depthWrite: false, // avoids sorting artifacts between overlapping transparent shards
	});

	faces.forEach((tri) => {
	  const centroid = new THREE.Vector3()
		.add(tri[0]).add(tri[1]).add(tri[2]).divideScalar(3);

	  const v0 = tri[0].clone().sub(centroid);
	  const v1 = tri[1].clone().sub(centroid);
	  const v2 = tri[2].clone().sub(centroid);

	  const geo = new THREE.BufferGeometry();
	  geo.setAttribute('position', new THREE.Float32BufferAttribute([
		v0.x, v0.y, v0.z,
		v1.x, v1.y, v1.z,
		v2.x, v2.y, v2.z,
	  ], 3));
	  geo.computeVertexNormals();

	  const edgeGeo = new THREE.BufferGeometry().setFromPoints([v0, v1, v2, v0]);
	  const edgeMat = new THREE.LineBasicMaterial({
		color: 0xd8b8ff, transparent: true, opacity: 0.3,
	  });

	  const mesh = new THREE.Mesh(geo, baseMaterial.clone());
	  const edges = new THREE.Line(edgeGeo, edgeMat);
	  mesh.add(edges);

	  const scatterRadius = 5.5 + Math.random() * 3.5;
	  const orbitAxis = new THREE.Vector3(
		Math.random() - 0.5,
		Math.random() - 0.5,
		Math.random() - 0.5
	  ).normalize();
	  const orbitPhase = Math.random() * Math.PI * 2;
	  const orbitSpeed = 0.25 + Math.random() * 0.25;

	  const scatterEuler = new THREE.Euler(
		(Math.random() - 0.5) * 0.9,
		(Math.random() - 0.5) * 0.9,
		(Math.random() - 0.5) * 0.9
	  );

	  shards.push({
		mesh,
		targetPos: centroid.clone(),
		scatterRadius,
		orbitAxis,
		orbitPhase,
		orbitSpeed,
		scatterEuler,
		orbitAccum: orbitPhase,
	  });

	  crystalGroup.add(mesh);
	});


	// ---------- Layout: crystal sits at H * 0.42 ----------
	function layoutCrystal() {
	  const w = window.innerWidth;
	  const h = window.innerHeight;
	  const centerScreenY = h * 0.4;
	  const centerScreenX = w * 0.505; 
	  
	  const dy = centerScreenY - h / 2;
	  const dx = centerScreenX - w / 2;
	   
	  const vFovRad = (camera.fov * Math.PI) / 180;
	  const worldPerPixel = (2 * Math.tan(vFovRad / 2) * camera.position.z) / h;
	  
	  camera.lookAt(dx * worldPerPixel, dy * worldPerPixel, 0);
	}

	function onResize() {
	  const w = window.innerWidth;
	  const h = window.innerHeight;
	  renderer.setSize(w, h);
	  camera.aspect = w / h;
	  camera.updateProjectionMatrix();
	  layoutCrystal();
	}
	window.addEventListener('resize', onResize);
	onResize();

	// ---------- Scroll timing ----------
	// Choreography:
	//   rawP 0.00 -> 0.55   : crystal assembles (p goes 0 -> 1)
	//   rawP 0.52           : crystal reaches ~95% assembly
	//   rawP 0.52 -> 0.75   : ARC panel fades in
	//   rawP 0.75+          : ARC fully visible, crystal fully assembled
	//
	// Crystal p is the *linear* assembly progress; the shards use `p` directly.
	// Note: this is the raw normalized scroll in the stage (not smoothed).
	const CRYSTAL_END = 0.55;         // crystal fully assembled at this rawP
	const ARC_START   = 0.52;         // ARC starts fading when rawP hits this
	const ARC_END     = 0.75;         // ARC fully visible at this rawP

	let targetProgress = 0;
	let progress = 0;

	function onScroll() {
	  const maxScroll = stage.offsetHeight - window.innerHeight;
	  const rawP = maxScroll > 0
		? Math.max(0, Math.min(1, window.scrollY / maxScroll))
		: 0;

	  // Crystal assembly: 0 -> 1 over [0, CRYSTAL_END]
	  targetProgress = Math.max(0, Math.min(1, rawP / CRYSTAL_END));
	}
	window.addEventListener('scroll', onScroll, { passive: true });
	onScroll();

	// ---------- Animation ----------
	const clock = new THREE.Clock();
	const scatterQuat = new THREE.Quaternion();
	const assembledQuat = new THREE.Quaternion();

	let crystalSpinAngle = 0;
	let wobblePhase = 0;
	let pulsePhase = 0;

	function easeOutCubic(t) { return 1 - Math.pow(1 - t, 3); }

	function animate() {
	  requestAnimationFrame(animate);

	  const delta = Math.min(clock.getDelta(), 0.1);
	  const p = progress;

	  // Spin/wobble/pulse: delta-accumulated so scroll-speed changes and idle
	  // time never cause a jump.
	  const spinSpeed = 0.3 + p * 0.3;
	  crystalSpinAngle += delta * spinSpeed;
	  wobblePhase += delta;
	  pulsePhase += delta;

	  crystalGroup.rotation.y = crystalSpinAngle;
	  crystalGroup.rotation.x = Math.sin(wobblePhase * 0.7) * 0.06 * p;
	  crystalGroup.rotation.z = Math.cos(wobblePhase * 0.5) * 0.04 * p;
	  const pulse = 1 + Math.sin(pulsePhase * 1.5) * 0.015 * p;
	  crystalGroup.scale.setScalar(pulse);

	  shards.forEach((s) => {
		s.orbitAccum += delta * s.orbitSpeed;
		const local = new THREE.Vector3(
		  Math.cos(s.orbitAccum) * s.scatterRadius,
		  Math.sin(s.orbitAccum) * s.scatterRadius,
		  0
		);
		local.applyAxisAngle(s.orbitAxis, s.orbitAxis.x * 1.7);
		const scatteredPos = local;

		scatterQuat.setFromEuler(s.scatterEuler);

		const e = p;
		s.mesh.position.lerpVectors(scatteredPos, s.targetPos, e);
		s.mesh.quaternion.slerpQuaternions(scatterQuat, assembledQuat, e);
		s.mesh.scale.setScalar(0.85 + e * 0.15);

		const mat = s.mesh.material;
		mat.opacity = 0.55 + e * 0.45;
		mat.emissiveIntensity = 0.4 + e * 0.9;
		mat.color.setHSL(0.73, 0.75, 0.45 + e * 0.15);

		if (s.mesh.children[0]) {
		  s.mesh.children[0].material.opacity = 0.2 + e * 0.55;
		}
	  });

	  // Smooth the visual progress toward targetProgress.
	  progress += (targetProgress - progress) * Math.min(1, delta * 10);

	  // ---- ARC panel timing (reads raw scroll, not smoothed p) ----
	  const maxScroll = stage.offsetHeight - window.innerHeight;
	  const rawP = maxScroll > 0
		? Math.max(0, Math.min(1, window.scrollY / maxScroll))
		: 0;
	  const termProgress = Math.max(0, Math.min(1, (rawP - ARC_START) / (ARC_END - ARC_START)));
	  const termEase = easeOutCubic(termProgress);
	  terminal.style.opacity = termEase;
	  terminal.style.transform =
		'translateY(' + (18 * (1 - termEase)) + 'px) scale(' + (0.94 + 0.06 * termEase) + ')';
	  terminal.style.pointerEvents = termEase > 0.05 ? 'auto' : 'none';

	  // Scroll hint: fades out over the first ~33% of scroll.
	  hint.style.opacity = Math.max(0, 1 - rawP * 3);

	  renderer.render(scene, camera);
	}

	if (reduceMotion) {
	  progress = 1;
	  terminal.style.opacity = 1;
	  terminal.style.transform = 'none';
	  terminal.style.pointerEvents = 'auto';
	  hint.style.display = 'none';
	  shards.forEach((s) => {
		s.mesh.position.copy(s.targetPos);
		s.mesh.quaternion.copy(assembledQuat);
		s.mesh.scale.setScalar(1);
		const mat = s.mesh.material;
		mat.opacity = 1;
		mat.emissiveIntensity = 1.3;
		mat.color.setHSL(0.73, 0.75, 0.6);
		if (s.mesh.children[0]) s.mesh.children[0].material.opacity = 0.75;
	  });
	  renderer.render(scene, camera);
	} else {
	  requestAnimationFrame(animate);
	}

	// Hook points for the existing WP/NFC login flow — unchanged.
	const dropdown = document.querySelector('.nf-dropdown');
	const infoBtn = document.getElementById('nf-info-btn');

	infoBtn.addEventListener('click', (e) => {
	   e.stopPropagation();
	   const isOpen = dropdown.classList.toggle('open');
	   infoBtn.setAttribute('aria-expanded', isOpen);
	});

	// Close when clicking outside or pressing Escape
	document.addEventListener('click', () => {
	   dropdown.classList.remove('open');
	   infoBtn.setAttribute('aria-expanded', 'false');
	});
	
	document.getElementById('nf-login-btn').addEventListener('click', function () {
	  window.location.href = '/login.php' + devbypass;
	});
	document.getElementById('nf-option-1').addEventListener('click', () => {
	  window.location.href = '/info.php';
	});
	document.getElementById('nf-option-2').addEventListener('click', () => {
	  window.location.href = '/info.php';
	});
	</script>

	</body>
</html>
