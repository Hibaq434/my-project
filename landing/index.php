<?php
$pageTitle = "Eco Tracker - Beautiful Landing";
$additionalHead = '
<link rel="stylesheet" href="./style.css">
<link rel="preconnect" href="https://esm.sh">
<link rel="dns-prefetch" href="https://esm.sh">
';
include '../public/includes/header.php';
?>
<svg id="svg-filters" style="position: absolute; width: 0; height: 0;">
  <defs>
    <filter id="water-distortion" x="-20%" y="-20%" width="140%" height="140%">
      <feTurbulence id="turbulence" baseFrequency="0.015 0.01" numOctaves="2" result="noise" />
      <feDisplacementMap in="SourceGraphic" in2="noise" scale="8" />
    </filter>
  </defs>
</svg>

<div class="loader" id="loader">
  <div class="progress-percentage" id="progress-percentage">0%</div>
  <div class="progress-container">
    <div class="progress-bar" id="progress-bar"></div>
  </div>
  <div class="loading-text">Loading a beautiful experience for you</div>    
</div>

<main class="hero" id="hero">
  <div class="hero__content">
    <h1 class="hero__title">Eco Tracker</h1>
  </div>
</main>

<script type="module" src="./script.js"></script>


