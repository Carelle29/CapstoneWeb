
// js/script.js
console.log("Script loaded!");
// You can add animations, nav toggles, etc. here later.
// Carousel functionality (unchanged)
const slides = document.querySelectorAll('.carousel-slide');
const indicators = document.querySelectorAll('.carousel-indicator');
let index = 0;

setInterval(() => {
  slides.forEach((slide, i) => {
    slide.style.opacity = i === index ? '1' : '0';
    indicators[i].classList.toggle('bg-green-400', i === index);
    indicators[i].classList.toggle('opacity-50', i !== index);
  });
  index = (index + 1) % slides.length;
}, 4000);

// Vision Card hover toggle opacity
function swapVision() {
  document.getElementById('visionFront').style.opacity = '0';
  document.getElementById('visionHover').style.opacity = '1';
  const visionCard = document.getElementById('visionCard');
  // Change background to gradient on hover
  visionCard.classList.add('bg-gradient-to-br', 'from-teal-600', 'to-green-400');
  visionCard.classList.remove('vision-bg');
}

function restoreVision() {
  document.getElementById('visionFront').style.opacity = '1';
  document.getElementById('visionHover').style.opacity = '0';
  const visionCard = document.getElementById('visionCard');
  // Restore original background
  visionCard.classList.remove('bg-gradient-to-br', 'from-teal-600', 'to-green-400');
  visionCard.classList.add('vision-bg');
}

function swapMission() {
  document.getElementById('missionDefault').style.opacity = '0';
  document.getElementById('missionHover').style.opacity = '1';

  // Hide Vision Content
  document.getElementById('visionContent').classList.add('covered');
}

function restoreMission() {
  document.getElementById('missionDefault').style.opacity = '1';
  document.getElementById('missionHover').style.opacity = '0';

  // Show Vision Content
  document.getElementById('visionContent').classList.remove('covered');
}

// Placeholder for future animations or scroll interactions
console.log("About Us section loaded");
