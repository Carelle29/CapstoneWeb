<?php include('includes/header.php'); ?>

<script>
  window.scrollTo(0, 0);
</script>

<!-- Hero Section -->
<section class="relative h-[calc(100vh-72px)] overflow-hidden">
  <!-- Static Background Image -->
  <div class="absolute inset-0 bg-cover bg-center" style="background-image: url('assets/aboutbg.jpg');"></div>

  <!-- Overlay -->
  <div class="absolute inset-0 bg-black bg-opacity-50 z-0"></div>

  <!-- Content -->
  <div class="relative z-10 container mx-auto px-1 md:px-2 flex flex-col md:flex-row items-start justify-between h-full pt-12 md:pt-8">
    <!-- Left Text -->
    <div class="max-w-xl pt-4 text-white">
      <h1 class="text-5xl md:text-7xl font-bold leading-tight">
        Beyond <span class="text-green-400">your</span>
      </h1>
      <h1 class="text-5xl md:text-7xl font-bold mt-1">Imagenetion</h1>
      <div class="flex gap-4 mt-8">
        <a href="register.php" class="btn-glass">Sign up</a>
      </div>
    </div>
    <!-- Right Text -->
    <div class="hidden md:block text-right text-white text-base md:text-lg font-light pt-60 pr-4">
      <p>Empowering builders and businesses<br />through trusted materials and<br />lasting partnerships.</p>
    </div>
  </div>
</section>

<!-- About Section -->
<section class="w-full px-6 md:px-16 lg:px-24 py-20 bg-gray-900 text-gray-300">
  <div class="max-w-4xl mx-auto">
    <h2 class="text-5xl font-extrabold text-green-400 mb-12 text-center">ABOUT US</h2>

    <div class="relative border-l-2 border-gray-600 pl-10">
      <!-- Dot 1 -->
      <div class="absolute w-6 h-6 bg-gray-100 rounded-full left-[-13px] top-0 border-4 border-gray-900"></div>

      <div class="mb-16">
        <h3 class="text-green-400 text-xl font-semibold mb-2">Imagenation</h3>
        <p class="leading-relaxed text-justify">
          Imagenation Enterprise provides reliable, high-quality glass and aluminum materials for modern construction. 
          We're committed to helping builders meet project demands through durable products, expert service, and efficient supply solutions.
        </p>
      </div>

      <!-- Dot 2 -->
      <div class="absolute w-6 h-6 bg-gray-100 rounded-full left-[-13px] top-[200px] border-4 border-gray-900"></div>

      <div>
        <h3 class="text-green-400 text-xl font-semibold mb-2">How we started ?</h3>
        <p class="leading-relaxed text-justify text-gray-300">
          <strong>Founded in 2020</strong>, Imagenation Enterprise has grown from a small operation into a trusted supplier 
          of glass and aluminum materials for projects of all sizes. Serving residential renovations to large commercial builds, 
          we prioritize quality, reliability, and strong partnerships with contractors and architects.
          Driven by innovation, we use advanced tools like <strong>ClearTrack</strong> to enhance inventory, project tracking, 
          and client coordination. Proudly contributing to modern infrastructure, we build progress — <em>one project at a time</em>.
        </p>
      </div>
    </div>
  </div>
</section>

<!-- Projects and Objectives Section -->
<section class="w-full px-6 md:px-16 lg:px-24 py-20 bg-gray-900 text-gray-300">
  <h2 class="text-5xl font-extrabold text-green-400 mb-10 text-center">Projects</h2>

  <!-- Carousel Container -->
  <div class="w-full max-w-6xl mx-auto overflow-hidden">
    <div id="carousel" class="carousel flex overflow-x-auto gap-4 px-6 sm:px-10">
      <img src="assets/project1.jpg" alt="Project 1"
        class="carousel-item w-[280px] sm:w-[300px] rounded-lg shadow-lg object-cover cursor-pointer"
        onmouseenter="scrollSlight(this)" onmouseleave="resetScroll()" />
      <img src="assets/project2.jpg" alt="Project 2"
        class="carousel-item w-[280px] sm:w-[300px] rounded-lg shadow-lg object-cover cursor-pointer"
        onmouseenter="scrollToCenter(this)" onmouseleave="resetScroll()" />
      <img src="assets/project3.jpg" alt="Project 3"
        class="carousel-item w-[280px] sm:w-[300px] rounded-lg shadow-lg object-cover" />
      <img src="assets/project4.jpg" alt="Project 4"
        class="carousel-item w-[280px] sm:w-[300px] rounded-lg shadow-lg object-cover cursor-pointer"
        onmouseenter="scrollToCenter(this)" onmouseleave="resetScroll()" />
      <img src="assets/project5.jpg" alt="Project 5"
        class="carousel-item w-[280px] sm:w-[300px] rounded-lg shadow-lg object-cover cursor-pointer"
        onmouseenter="scrollSlight(this)" onmouseleave="resetScroll()" />
    </div>
  </div>

  <!-- Objectives -->
  <div class="mt-10 text-center max-w-2xl mx-auto px-4">
    <h3 class="text-green-400 text-lg font-semibold mb-2">Overall Objectives</h3>
    <p class="leading-relaxed">
      Imagenation Enterprise aims to provide high-quality materials, deliver reliable service, embrace innovation,
      build strong partnerships, and grow sustainably with integrity and professionalism.
    </p>
    <button class="mt-6 bg-green-500 hover:bg-green-400 text-white px-6 py-2 rounded-md transition-all duration-200">
      JOIN NOW
    </button>
  </div>
</section>

<!-- Location Section -->
<section class="w-full px-6 md:px-16 lg:px-24 py-20 bg-gray-900 text-gray-300">
  <div class="max-w-7xl mx-auto">
    <div class="flex flex-col md:flex-row gap-16 items-start">
      <!-- Text Section -->
      <div class="md:w-1/2">
        <h2 class="text-5xl font-extrabold text-green-400 mb-8">Location</h2>
        <p class="text-xl leading-relaxed tracking-wide">
          Imagenetion Enterprise is proudly located in Poblacion, San Nicolas, Batangas, at coordinates
          <strong class="text-green-300">13°55'40.1"N, 120°57'13.4"E</strong>. Situated in the heart of a growing local business district,
          our location allows us to efficiently serve clients across Batangas and nearby regions. With easy access
          to transportation routes and local development hubs, we are well-positioned to support projects of all sizes—
          offering <span class="text-white font-semibold">quality materials</span>, <span class="text-white font-semibold">dependable service</span>, and
          <span class="text-white font-semibold">timely delivery</span> <span class="text-gray-400 italic">where it matters most</span>.
        </p>
      </div>

      <!-- Google Map Embed -->
      <div class="md:w-1/2 rounded-2xl overflow-hidden shadow-2xl border border-gray-700">
        <iframe 
          src="https://www.google.com/maps/embed?pb=!1m17!1m12!1m3!1d3872.516913885475!2d120.95115607509341!3d13.927798986482623!2m3!1f0!2f0!3f0!3m2!1i1024!2i768!4f13.1!3m2!1m1!2zMTPCsDU1JzQwLjEiTiAxMjDCsDU3JzEzLjQiRQ!5e0!3m2!1sen!2sph!4v1738262745157!5m2!1sen!2sph" 
          width="100%" height="400" style="border:0;" allowfullscreen="" loading="lazy" 
          referrerpolicy="no-referrer-when-downgrade">
        </iframe>
      </div>
    </div>
  </div>
</section>

<!-- JavaScript Scroll Logic -->
<script>
  const carousel = document.getElementById('carousel');
  const centerItem = document.querySelectorAll('.carousel-item')[2];
  let resetTimer;

  function scrollToCenter(item) {
    clearTimeout(resetTimer);
    item.scrollIntoView({ behavior: 'smooth', inline: 'center', block: 'nearest' });
  }

  function scrollSlight(item) {
    clearTimeout(resetTimer);
    const itemRect = item.getBoundingClientRect();
    const carouselRect = carousel.getBoundingClientRect();
    const itemCenter = itemRect.left + itemRect.width / 2;
    const carouselCenter = carouselRect.left + carouselRect.width / 2;
    const direction = itemCenter > carouselCenter ? 1 : -1;

    carousel.scrollBy({
      left: 20 * direction,
      behavior: 'smooth'
    });
  }

  function resetScroll() {
    clearTimeout(resetTimer);
    resetTimer = setTimeout(() => {
      centerItem.scrollIntoView({ behavior: 'smooth', inline: 'center', block: 'nearest' });
    }, 800);
  }
</script>

<!-- Optional custom styles -->
<style>
  body {
    font-family: 'Poppins', sans-serif;
  }

  .carousel {
    scroll-snap-type: x mandatory;
    -webkit-overflow-scrolling: touch;
    scroll-behavior: smooth;
  }

  .carousel::-webkit-scrollbar {
    display: none;
  }

  .carousel-item {
    scroll-snap-align: center;
    flex: 0 0 auto;
  }
</style>

<script src="script.js"></script>

<?php include('includes/footer.php'); ?>
