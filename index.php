<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>Imagenetion</title>
  <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;600;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="assets/css/style.css">
    <script src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js" defer></script>
  <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-black text-white font-sans">

  <!-- Navbar -->
  <nav class="w-full bg-black min-h-[56px] h-14 px-8 py-2 flex items-center justify-between shadow-md">
    <img src="assets/logo.png" alt="Imagenetion Logo" class="h-8 md:h-10">
    <ul class="flex gap-6 text-sm md:text-base font-semibold">
      <li><a href="index.php" class="hover:text-cyan-400">HOME</a></li>
      <li><a href="about.php" class="hover:text-cyan-400">ABOUT US</a></li>
      <li><a href="index.php#services" class="hover:text-cyan-400">SERVICES</a></li>
      <li><a href="login.php" class="hover:text-cyan-400">LOGIN</a></li>
    </ul>
  </nav>

  <!-- Hero Section with Carousel -->
  <section class="relative h-[calc(100vh-72px)] overflow-hidden">
    <div class="carousel-slide absolute inset-0 bg-cover bg-center transition-opacity duration-1000" style="background-image: url('assets/bg1.jpg'); opacity: 1;"></div>
    <div class="carousel-slide absolute inset-0 bg-cover bg-center transition-opacity duration-1000" style="background-image: url('assets/bg2.jpg'); opacity: 0;"></div>
    <div class="carousel-slide absolute inset-0 bg-cover bg-center transition-opacity duration-1000" style="background-image: url('assets/bg3.jpg'); opacity: 0;"></div>

    <div class="absolute inset-0 bg-black bg-opacity-50 z-0"></div>

    <div class="relative z-10 container mx-auto px-1 md:px-2 flex flex-col md:flex-row items-start justify-between h-full pt-12 md:pt-8">
      <!-- Left Text -->
      <div class="max-w-xl pt-4">
        <h1 class="text-5xl md:text-7xl font-bold leading-tight">
          Beyond <span class="text-green-400">your</span>
        </h1>
        <h1 class="text-5xl md:text-7xl font-bold mt-1">Imagenetion</h1>
        <div class="flex gap-4 mt-8">
          <a href="register.php" class="btn-glass">Sign up</a>
          <a href="about.php" class="btn-glass">Learn more →</a>
        </div>
      </div>
      <!-- Right Text -->
      <div class="hidden md:block text-right text-white text-base md:text-lg font-light pt-60 pr-4">
        <p>Delivering quality materials<br/>with trusted service to build<br/>your success</p>
      </div>
    </div>

    <!-- Carousel Indicators -->
    <div class="absolute bottom-4 left-1/2 transform -translate-x-1/2 flex space-x-2 z-20">
      <span class="carousel-indicator w-4 h-1 bg-green-400"></span>
      <span class="carousel-indicator w-4 h-1 bg-white opacity-50"></span>
      <span class="carousel-indicator w-4 h-1 bg-white opacity-50"></span>
    </div>
  </section>

  <!-- Services Section -->
  <section id="services" class="px-6 py-10 lg:px-20 bg-gray-900">
    <div class="grid grid-cols-2 md:grid-cols-4 gap-4 mb-10">
      <img src="assets/service1.jpg" alt="Service 1" class="w-full h-32 object-cover rounded">
      <img src="assets/service2.jpg" alt="Service 2" class="w-full h-32 object-cover rounded">
      <img src="assets/service3.jpg" alt="Service 3" class="w-full h-32 object-cover rounded">
      <img src="assets/service4.png" alt="Service 4" class="w-full h-32 object-cover rounded">
    </div>

    <h2 class="text-center text-2xl font-semibold mb-4">Our Services</h2>

    <!-- About Us Row -->
    <div class="flex flex-col lg:flex-row justify-between gap-8 max-w-6xl mx-auto">
      <!-- Left: About Us Heading -->
      <div class="lg:w-1/3">
        <h3 class="text-green-400 font-bold text-xl">ABOUT US</h3>
      </div>

      <!-- Right: Main Paragraph -->
      <div class="lg:w-2/3">
        <p class="text-white text-lg leading-relaxed font-semibold">
          Imagenetion Enterprise provides reliable, high-quality glass and aluminum materials for modern construction.
          We're committed to helping builders meet project demands through durable products, expert service, and efficient supply solutions.
        </p>
      </div>
    </div>

    <!-- Bottom Paragraph + Button -->
    <div class="max-w-6xl mx-auto mt-6 lg:pl-1 lg:pr-0">
      <p class="text-gray-300 text-base leading-relaxed mb-4">
        Founded in 2020, Imagenetion Enterprise has grown from a small operation into a trusted supplier of glass and aluminum materials for projects of all sizes.
        Serving residential renovations to large commercial builds, we prioritize quality, reliability, and strong partnerships with contractors and architects.
      </p>

      <!-- Button aligned right -->
      <div class="flex justify-end">
        <a href="about.php">
  <button  class="bg-gray-700 text-white text-sm px-6 py-2 rounded hover:bg-gray-600 transition">
          Read More
        </button>
</a>
      
      </div>
    </div>

  </section>
<section class="px-6 py-12 lg:px-20 bg-gray-900">
  <div class="flex flex-col md:flex-row gap-6 max-w-6xl mx-auto relative">
    
    <!-- Vision Card -->
    <div id="visionCard"
         class="relative w-full md:w-1/2 h-64 bg-cover bg-center rounded-lg transition-card vision-bg ">
      <div id="visionContent" class="absolute inset-0 bg-black bg-opacity-40 rounded-lg p-6 flex flex-col justify-end transition-opacity duration-300 z-10">
        <h3 class="text-green-400 font-bold text-lg">OUR VISION</h3>
        <p class="text-white text-sm mt-2">
          To become a trusted leader in the construction supply industry, known for our commitment to excellence,
          forward-thinking approach, and strong partnerships that drive progress in every build.
        </p>
      </div>
    </div>

    <!-- Mission Card -->
    <div id="missionCard"
         class="relative w-full md:w-1/2 h-64 bg-gradient-to-br from-teal-600 to-green-400 rounded-lg cursor-pointer transition-card overflow-hidden z-20"
         onmouseover="swapMission()" onmouseout="restoreMission()">
      
      <!-- Front View -->
      <div id="missionDefault"
           class="absolute inset-0 flex flex-col items-center justify-center text-white transition-opacity duration-300">
        <svg class="w-10 h-10 mb-2" fill="none" stroke="currentColor" stroke-width="2"
             viewBox="0 0 24 24">
          <path stroke-linecap="round" stroke-linejoin="round"
                d="M12 20h9M12 4H3m0 0v16m18-16v16m-9-8h6" />
        </svg>
        <h3 class="text-green-400 font-bold text-lg">OUR MISSION</h3>
        <div class="text-4xl text-green-300 mt-1">&gt;</div>
      </div>

      <!-- Hover View -->
      <div id="missionHover"
           class="absolute inset-0 p-6 opacity-0 flex flex-col justify-center text-white transition-opacity duration-300">
        <h3 class="text-green-400 font-bold text-lg">OUR MISSION</h3>
        <p class="text-white text-sm mt-2">
          To deliver high-quality glass and aluminum materials with reliable service and innovative solutions.
          We strive to build strong client relationships and embrace modern technology.
        </p>
      </div>
    </div>
  </div>

  <!-- Description -->
  <div class="max-w-6xl mx-auto mt-8">
    <p class="text-center text-white text-lg font-semibold leading-relaxed">
      Imagenetion Enterprise is committed to delivering high-quality glass and aluminum materials with reliable service and innovative solutions.
      <span class="text-gray-400">By building strong client relationships and embracing modern technology.</span>
    </p>
  </div>
</section>
<section class="relative px-6 py-12 lg:px-20 bg-gray-900 text-white">
  <!-- Background Image (top half only) -->
  <div class="absolute top-0 left-0 w-full h-1/2 bg-[url('assets/testibg.jpg')] bg-cover bg-center z-0"></div>
  <div class="absolute top-0 left-0 w-full h-1/2 bg-black/60 z-10"></div>

  <!-- Section Content -->
  <div class="relative z-20">
    <h2 class="text-4xl font-bold text-center text-green-400 mb-10">Testimonials</h2>
    <div class="flex flex-col md:flex-row justify-center gap-8">
      <!-- Testimonial Card -->
<div class="bg-gray-400 p-8 rounded-lg w-full max-w-xs flex flex-col justify-between min-h-[280px]">
        <p class="text-sm mb-4">"Lorem ipsum dolor sit amet, consectetur adipiscing elit, sed do eiusmod tempor."</p>
        <div class="flex items-center gap-4 mt-auto">
          <img src="assets/testi2.jpg" alt="Sir Julius" class="w-14 h-14 rounded-full object-cover">
          <span class="font-semibold">Sir Julius</span>
        </div>
      </div>

      <div class="bg-gray-400 p-8 rounded-lg w-full max-w-xs flex flex-col justify-between min-h-[280px]">
        <p class="text-sm mb-4">"Lorem ipsum dolor sit amet, consectetur adipiscing elit, sed do eiusmod tempor."</p>
        <div class="flex items-center gap-4 mt-auto">
          <img src="assets/testi1.jpg" alt="Selim Corp" class="w-14 h-14 rounded-full object-cover">
          <span class="font-semibold">Selim Corp</span>
        </div>
      </div>

 <div class="bg-gray-400 p-8 rounded-lg w-full max-w-xs flex flex-col justify-between min-h-[280px]">
        <p class="text-sm mb-4">"Lorem ipsum dolor sit amet, consectetur adipiscing elit, sed do eiusmod tempor."</p>
        <div class="flex items-center gap-4 mt-auto">
          <img src="assets/testi3.png" alt="Ms. Ash" class="w-14 h-14 rounded-full object-cover">
          <span class="font-semibold">Ms. Ash</span>
        </div>
      </div>
    </div>
  </div>
</section>

<section class="bg-gray-950 px-6 py-12 lg:px-20 text-white">
  <div class="max-w-6xl mx-auto">
    <div class="flex flex-col md:flex-row items-start gap-10">
      
      <!-- FAQ Image -->
      <div class="md:w-1/2">
        <img src="assets/faqs.jpg" 
             alt="FAQ Image" 
             class="rounded-lg w-full object-cover">
      </div>

      <!-- FAQ Content -->
      <div class="md:w-1/2">
        <div class="flex items-center gap-2 mb-4">
          <h2 class="text-3xl font-bold text-green-400">FAQs</h2>
          <div class="bg-blue-500 text-white rounded-full p-2">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
              <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7" />
            </svg>
          </div>
        </div>

        <!-- Accordion List -->
        <div class="space-y-4" x-data="{ open: null }">
          
          <!-- FAQ Item -->
          <div class="border-b border-gray-700 pb-3" x-data="{ id: 1 }">
            <button class="flex justify-between w-full text-left" @click="open === id ? open = null : open = id">
              <span>How do I get started with a new project?</span>
              <svg :class="open === id ? 'rotate-180' : ''" class="w-5 h-5 text-white transform transition-transform" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
              </svg>
            </button>
            <div x-show="open === id" x-transition class="mt-2 text-sm text-gray-400">
              You can contact us via email or phone to schedule a consultation and we'll walk you through the process.
            </div>
          </div>

          <!-- FAQ Item -->
          <div class="border-b border-gray-700 pb-3" x-data="{ id: 2 }">
            <button class="flex justify-between w-full text-left" @click="open === id ? open = null : open = id">
              <span>What is the typical timeline for completing a project?</span>
              <svg :class="open === id ? 'rotate-180' : ''" class="w-5 h-5 text-white transform transition-transform" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
              </svg>
            </button>
            <div x-show="open === id" x-transition class="mt-2 text-sm text-gray-400">
              Timelines vary depending on the complexity, but we'll give a detailed schedule during the planning phase.
            </div>
          </div>

          <!-- FAQ Item -->
          <div class="border-b border-gray-700 pb-3" x-data="{ id: 3 }">
            <button class="flex justify-between w-full text-left" @click="open === id ? open = null : open = id">
              <span>How do you determine the cost of the project?</span>
              <svg :class="open === id ? 'rotate-180' : ''" class="w-5 h-5 text-white transform transition-transform" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
              </svg>
            </button>
            <div x-show="open === id" x-transition class="mt-2 text-sm text-gray-400">
              We consider factors like materials, labor, timeline, and special requirements to estimate the cost.
            </div>
          </div>

          <!-- FAQ Item -->
          <div class="border-b border-gray-700 pb-3" x-data="{ id: 4 }">
            <button class="flex justify-between w-full text-left" @click="open === id ? open = null : open = id">
              <span>Can you help with obtaining permits and approvals?</span>
              <svg :class="open === id ? 'rotate-180' : ''" class="w-5 h-5 text-white transform transition-transform" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
              </svg>
            </button>
            <div x-show="open === id" x-transition class="mt-2 text-sm text-gray-400">
              Yes! We assist with all documentation and liaise with local authorities to streamline approvals.
            </div>
          </div>

        </div>
      </div>
    </div>
  </div>
</section>

  <!-- Footer Section -->
<footer class="bg-black text-white px-6 lg:px-20 py-10">
  <div class="flex flex-col md:flex-row justify-between items-start md:items-center gap-8">

    <!-- Left Section: Branding and CTA -->
    <div>
      <h2 class="text-2xl font-bold leading-tight">
        Beyond <span class="text-green-400">your</span><br />
        Imagenetion
      </h2>
      <a href="register.php" class="mt-4 px-6 py-2 bg-gray-700 text-sm rounded hover:bg-gray-600 transition flex items-center gap-2 inline-block">GET IN TOUCH →</a>
    </div>

    <!-- Right Section: Social Links -->
    <div class="flex flex-col gap-2 text-sm font-medium">
      <a href="#" class="hover:text-green-400">Facebook</a>
      <a href="#" class="hover:text-green-400">Linked In</a>
      <a href="#" class="hover:text-green-400">Instagram</a>
    </div>
  </div>

  <!-- Bottom Bar -->
  <div class="mt-10 border-t border-gray-700 pt-6 flex flex-col md:flex-row justify-between items-center text-xs text-gray-400">
    <p>Copyright © 2025. All Rights Reserved.</p>
    <div class="flex gap-4 mt-2 md:mt-0">
      <a href="#" class="hover:text-white">Terms of Use</a>
      <span>•</span>
      <a href="#" class="hover:text-white">Privacy</a>
    </div>
  </div>
</footer>

  <script src="script.js"></script>
</body>
</html>
