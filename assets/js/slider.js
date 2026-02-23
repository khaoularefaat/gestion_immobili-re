  // Slider functionality per card
  const sliders = {};

  function nextSlide(sliderId){
    const slider = document.getElementById(sliderId);
    const slides = slider.querySelector('.slides');
    if(!sliders[sliderId]) sliders[sliderId] = 0;
    sliders[sliderId]++;
    if(sliders[sliderId] >= slides.children.length) sliders[sliderId] = 0;
    slides.style.transform = `translateX(-${sliders[sliderId]*100}%)`;
  }

  function prevSlide(sliderId){
    const slider = document.getElementById(sliderId);
    const slides = slider.querySelector('.slides');
    if(!sliders[sliderId]) sliders[sliderId] = 0;
    sliders[sliderId]--;
    if(sliders[sliderId] < 0) sliders[sliderId] = slides.children.length - 1;
    slides.style.transform = `translateX(-${sliders[sliderId]*100}%)`;
  }