(function ($) {
  'use strict';

  $(document).ready(function () {

  // 1. Sticky Navbar on Scroll
  const header = $('.site-header');
  const backToTop = $('#backToTop');

  $(window).on('scroll', function () {
    const scrollPos = $(this).scrollTop();

    if (scrollPos > 40) {
      header.addClass('scrolled');
    } else {
      header.removeClass('scrolled');
    }

    if (scrollPos > 400) {
      backToTop.addClass('show');
    } else {
      backToTop.removeClass('show');
    }
  });

  // Back to Top Click
  backToTop.on('click', function (e) {
    e.preventDefault();
    $('html, body').animate({ scrollTop: 0 }, 600);
  });

  // 2. Initialize Owl Carousel for Bestselling Hampers
  const hamperCarousel = $('#bestsellingCarousel');
  if (hamperCarousel.length) {
    hamperCarousel.owlCarousel({
      loop: true,
      margin: 24,
      nav: false, // Using custom arrow buttons
      dots: false,
      autoplay: true,
      autoplayTimeout: 4500,
      autoplayHoverPause: true,
      smartSpeed: 700,
      responsive: {
        0: {
          items: 1,
          margin: 15
        },
        576: {
          items: 2,
          margin: 18
        },
        992: {
          items: 3,
          margin: 20
        },
        1200: {
          items: 4,
          margin: 24
        }
      }
    });

    // Custom Navigation Buttons
    $('#hamperPrev').on('click', function () {
      hamperCarousel.trigger('prev.owl.carousel');
    });

    $('#hamperNext').on('click', function () {
      hamperCarousel.trigger('next.owl.carousel');
    });
  }

  // 3. Initialize Owl Carousel for Testimonials
  const testimonialsCarousel = $('#testimonialsCarousel');
  if (testimonialsCarousel.length) {
    testimonialsCarousel.owlCarousel({
      startPosition: 1, // Displays Arjun Mehta, Priya Sharma, and Rahul Kapoor on initial load (matching Figma)
      loop: false,
      margin: 28,
      nav: false,
      dots: false,
      smartSpeed: 600,
      responsive: {
        0: {
          items: 1,
          margin: 16,
          startPosition: 0
        },
        768: {
          items: 2,
          margin: 20,
          startPosition: 0
        },
        1200: {
          items: 3,
          margin: 28,
          startPosition: 1
        }
      }
    });

    // Custom 3 Dots Click Navigation
    $('.testimonial-custom-dots .test-dot').on('click', function () {
      const slideIndex = parseInt($(this).data('slide'), 10);
      testimonialsCarousel.trigger('to.owl.carousel', [slideIndex, 500]);
      $('.testimonial-custom-dots .test-dot').removeClass('active');
      $(this).addClass('active');
    });

    // Sync active dot state on swipe / change
    testimonialsCarousel.on('changed.owl.carousel', function (event) {
      const current = event.item.index;
      let activeDot = 0;
      if (current <= 0) {
        activeDot = 0;
      } else if (current === 1) {
        activeDot = 1;
      } else {
        activeDot = 2;
      }
      $('.testimonial-custom-dots .test-dot').removeClass('active');
      $('.testimonial-custom-dots .test-dot').eq(activeDot).addClass('active');
    });
  }

  // 4. Initialize Owl Carousel for Hero Banner
  const heroCarousel = $('#heroCarousel');
  if (heroCarousel.length) {
    heroCarousel.owlCarousel({
      items: 1,
      loop: true,
      startPosition: 1, // Slide 2 active on initial load (matches Figma)
      autoplay: true,
      autoplayTimeout: 5000,
      autoplayHoverPause: true,
      smartSpeed: 800,
      nav: false,
      dots: false
    });

    // Custom 3-pill indicators click navigation
    $('.hero-dots .hero-dot').on('click', function () {
      const slideIndex = parseInt($(this).data('slide'), 10);
      heroCarousel.trigger('to.owl.carousel', [slideIndex, 600]);
      $('.hero-dots .hero-dot').removeClass('active').removeAttr('aria-selected');
      $(this).addClass('active').attr('aria-selected', 'true');
    });

    // Sync active dot state on slide transition (autoplay, swipe, or click)
    heroCarousel.on('changed.owl.carousel', function (event) {
      let activeIndex = 0;
      if (event.relatedTarget && typeof event.relatedTarget.relative === 'function') {
        activeIndex = event.relatedTarget.relative(event.relatedTarget.current());
      } else if (typeof event.page.index !== 'undefined' && event.page.index >= 0) {
        activeIndex = event.page.index % 3;
      }
      $('.hero-dots .hero-dot').removeClass('active').removeAttr('aria-selected');
      $('.hero-dots .hero-dot').eq(activeIndex).addClass('active').attr('aria-selected', 'true');
    });
  }

  // 5. Newsletter Form Submission Handling
  $('#newsletterForm').on('submit', function (e) {
    e.preventDefault();
    const emailInput = $(this).find('input[type="email"]');
    const emailVal = emailInput.val().trim();

    if (emailVal) {
      alert('Thank you for subscribing to Mridalia! Exclusive gifting ideas and offers are on their way to ' + emailVal);
      emailInput.val('');
    }
  });

  // 6. Enquiry Form Submission Handling
  $('#enquireForm').on('submit', function (e) {
    e.preventDefault();
    alert('Thank you for your enquiry! Our gifting consultant will connect with you within 24 hours.');
    const modalEl = document.getElementById('enquireModal');
    if (modalEl) {
      const modalInstance = bootstrap.Modal.getInstance(modalEl);
      if (modalInstance) {
        modalInstance.hide();
      }
    }
    this.reset();
  });

  // 7. Product Wishlist Toggle
  $(document).on('click', '.product-wishlist-btn', function (e) {
    e.preventDefault();
    $(this).toggleClass('active');
    const icon = $(this).find('i');
    if ($(this).hasClass('active')) {
      icon.removeClass('bi-heart').addClass('bi-heart-fill');
    } else {
      icon.removeClass('bi-heart-fill').addClass('bi-heart');
    }
  });

  // 8. Product Enquiry Trigger (Pre-fill WCCE Plugin Modal & Standard Modal)
  $(document).on('click', '.btn-detail-enquire.wcce-enquire-btn', function () {
    const qty = parseInt($('#qtyInput').val(), 10) || 1;
    const productTitle = $(this).attr('data-product-title') || $('h1.product-detail-title').text().trim();
    setTimeout(function () {
      const $msg = $('#modal-wcce-message');
      if ($msg.length) {
        $msg.val('Quantity: ' + qty + '\nI am interested in ordering ' + (qty > 1 ? qty + ' units of ' : '') + '"' + productTitle + '". Please provide pricing and volume details.');
      }
    }, 50);
  });

  $(document).on('click', '.btn-card-enquiry', function () {
    const productTitle = $(this).attr('data-product-title') || $(this).closest('.product-grid-card').find('.product-card-title').text().trim();
    if (productTitle) {
      $('#enquireModal').find('textarea').val('I am interested in ordering the "' + productTitle + '". Please provide pricing and volume details.');
      $('#enquireModal').find('input[name="wcce_product_title"], #wcce_product_title').val(productTitle);
    }
  });

  // 9. Product Listing Page: Live Filtering, Sorting & Pagination
  const productListing = (function () {
    const $grid = $('#productsGrid');
    if (!$grid.length) return;

    let currentPage = 1;
    const $countText = $('#productCountText');
    const perPageAttr = parseInt($countText.data('perpage'), 10) || 12;
    const $pagination = $('#listingPagination');
    const $sortSelect = $('#sortSelect');

    function getMatchingProducts() {
      const checkedCategories = [];
      $('.category-filter:checked').each(function () {
        checkedCategories.push($(this).data('category'));
      });

      const checkedOccasions = [];
      $('.occasion-filter:checked').each(function () {
        checkedOccasions.push($(this).data('occasion'));
      });

      const checkedFeatures = [];
      $('.feature-filter:checked').each(function () {
        checkedFeatures.push($(this).data('feature'));
      });

      const $items = $grid.find('.product-item-col');

      return $items.filter(function () {
        const itemCat = ($(this).data('category') || '').toString().toLowerCase();
        const itemOcc = ($(this).data('occasion') || '').toString().toLowerCase();
        const itemFeat = ($(this).data('feature') || '').toString().toLowerCase();

        // Match category
        if (checkedCategories.length > 0) {
          const matchCat = checkedCategories.some(function (cat) {
            return itemCat.indexOf(cat.toLowerCase()) !== -1;
          });
          if (!matchCat) return false;
        }

        // Match occasion
        if (checkedOccasions.length > 0) {
          const matchOcc = checkedOccasions.some(function (occ) {
            return itemOcc.indexOf(occ.toLowerCase()) !== -1;
          });
          if (!matchOcc) return false;
        }

        // Match feature
        if (checkedFeatures.length > 0) {
          const matchFeat = checkedFeatures.some(function (feat) {
            return itemFeat.indexOf(feat.toLowerCase()) !== -1;
          });
          if (!matchFeat) return false;
        }

        return true;
      });
    }

    function sortProducts($matching) {
      const sortVal = $sortSelect.val() || 'featured';
      const itemsArray = $matching.toArray();

      itemsArray.sort(function (a, b) {
        if (sortVal === 'price_asc') {
          return parseFloat($(a).data('price') || 0) - parseFloat($(b).data('price') || 0);
        } else if (sortVal === 'price_desc') {
          return parseFloat($(b).data('price') || 0) - parseFloat($(a).data('price') || 0);
        } else if (sortVal === 'date_desc') {
          return parseInt($(b).data('date') || 0, 10) - parseInt($(a).data('date') || 0, 10);
        } else {
          return parseInt($(a).data('index') || 0, 10) - parseInt($(b).data('index') || 0, 10);
        }
      });

      itemsArray.forEach(function (el) {
        $grid.append(el);
      });

      return $(itemsArray);
    }

    function renderPagination(totalCount, totalPages) {
      if (totalPages <= 1) {
        $pagination.empty();
        return;
      }

      let html = '';
      if (currentPage > 1) {
        html += '<a href="#" class="page-btn page-nav" data-page="' + (currentPage - 1) + '" aria-label="Previous Page"><i class="bi bi-chevron-left"></i></a>';
      }

      for (let i = 1; i <= totalPages; i++) {
        html += '<a href="#" class="page-btn page-num ' + (i === currentPage ? 'active' : '') + '" data-page="' + i + '">' + i + '</a>';
      }

      if (currentPage < totalPages) {
        html += '<a href="#" class="page-btn page-nav" data-page="' + (currentPage + 1) + '" aria-label="Next Page"><i class="bi bi-chevron-right"></i></a>';
      }

      $pagination.html(html);
    }

    function updateView(resetPage) {
      if (resetPage) {
        currentPage = 1;
      }

      const $all = $grid.find('.product-item-col');
      const $matching = getMatchingProducts();
      const $sorted = sortProducts($matching);

      const totalMatching = $sorted.length;
      const totalPages = Math.ceil(totalMatching / perPageAttr) || 1;

      if (currentPage > totalPages) {
        currentPage = totalPages;
      }

      $all.hide();

      const startIdx = (currentPage - 1) * perPageAttr;
      const endIdx = startIdx + perPageAttr;
      $sorted.slice(startIdx, endIdx).fadeIn(250);

      if (totalMatching === 0) {
        $countText.text('No products matching filters');
      } else {
        const shownCount = Math.min(endIdx, totalMatching);
        $countText.text('Showing ' + (startIdx + 1) + '-' + shownCount + ' of ' + totalMatching + ' products');
      }

      renderPagination(totalMatching, totalPages);
    }

    // Event listeners
    $('.filter-sidebar-card input[type="checkbox"]').on('change', function () {
      updateView(true);
    });

    $sortSelect.on('change', function () {
      updateView(false);
    });

    $('#clearFiltersBtn').on('click', function () {
      $('.filter-sidebar-card input[type="checkbox"]').prop('checked', false);
      $sortSelect.val('featured');
      updateView(true);
    });

    $pagination.on('click', '.page-btn', function (e) {
      e.preventDefault();
      const targetPage = parseInt($(this).data('page'), 10);
      if (targetPage && targetPage !== currentPage) {
        currentPage = targetPage;
        updateView(false);
        $('html, body').animate({ scrollTop: $grid.offset().top - 120 }, 400);
      }
    });

    // Check URL query param ?category=slug if no category is checked yet
    const urlParams = new URLSearchParams(window.location.search);
    const catQuery = urlParams.get('category');
    if (catQuery && $('.category-filter:checked').length === 0) {
      const $targetBox = $('.category-filter[data-category="' + catQuery + '"]');
      if ($targetBox.length) {
        $targetBox.prop('checked', true);
      }
    }

    // Initial render
    updateView(true);
  })();

  // 11. Product Details Gallery Thumbnail Switcher
  $('.gallery-thumb-item').on('click', function () {
    $('.gallery-thumb-item').removeClass('active');
    $(this).addClass('active');
    const newSrc = $(this).find('img').attr('src');
    const mainImg = $('#mainGalleryImg');
    mainImg.css('opacity', 0);
    setTimeout(function () {
      mainImg.attr('src', newSrc);
      mainImg.css('opacity', 1);
    }, 150);
  });

  // 12. Quantity Counter Increment / Decrement
  $('#btnQtyMinus').on('click', function () {
    const input = $('#qtyInput');
    let val = parseInt(input.val(), 10) || 1;
    if (val > 1) {
      input.val(val - 1);
    }
  });

  $('#btnQtyPlus').on('click', function () {
    const input = $('#qtyInput');
    let val = parseInt(input.val(), 10) || 1;
    input.val(val + 1);
  });

  // 13. Related Products Owl Carousel
  const relatedCarousel = $('#relatedCarousel');
  if (relatedCarousel.length) {
    relatedCarousel.owlCarousel({
      loop: true,
      margin: 24,
      nav: false,
      dots: false,
      autoplay: true,
      autoplayTimeout: 4000,
      autoplayHoverPause: true,
      smartSpeed: 600,
      responsive: {
        0: {
          items: 1,
          margin: 15
        },
        576: {
          items: 2,
          margin: 18
        },
        992: {
          items: 3,
          margin: 20
        },
        1200: {
          items: 4,
          margin: 24
        }
      }
    });
  }

  // 14. Product Details Tab Switcher
  $('.product-tab-link').on('click', function (e) {
    e.preventDefault();
    $('.product-tab-link').removeClass('active');
    $(this).addClass('active');
    const target = $(this).data('tab');
    if (target === 'shipping') {
      $('#overviewTabContent').hide();
      $('#shippingTabContent').fadeIn(250);
    } else {
      $('#shippingTabContent').hide();
      $('#overviewTabContent').fadeIn(250);
    }
  });

  // 15. Contact Form Submission Handling
  $('#contactForm').on('submit', function (e) {
    e.preventDefault();
    const name = $('#fullName').val() || 'there';
    alert('Thank you, ' + name + '! Your message has been sent successfully. Our team will get back to you shortly.');
    this.reset();
  });

  // 16. Blog Category Filter
  $('#blogFilterContainer .blog-filter-btn').on('click', function () {
    $('#blogFilterContainer .blog-filter-btn').removeClass('active');
    $(this).addClass('active');

    const filterVal = $(this).data('filter');
    const posts = $('.blog-post-item');

    if (filterVal === 'all') {
      posts.fadeIn(300);
    } else {
      posts.each(function () {
        const itemCat = $(this).data('category');
        if (itemCat === filterVal) {
          $(this).fadeIn(300);
        } else {
          $(this).fadeOut(200);
        }
      });
    }
  });

  // Activate category filter from URL query param if present
  if ($('#blogFilterContainer').length) {
    const urlParams = new URLSearchParams(window.location.search);
    const categoryParam = urlParams.get('category');
    if (categoryParam) {
      const targetBtn = $('#blogFilterContainer .blog-filter-btn[data-filter="' + categoryParam + '"]');
      if (targetBtn.length) {
        targetBtn.trigger('click');
      }
    }
  }

  // 17. Blog Live Search
  $('#blogSearchInput').on('input', function () {
    const query = $(this).val().toLowerCase().trim();
    const posts = $('.blog-post-item');

    if (!query) {
      // Revert to active category filter
      const activeFilter = $('#blogFilterContainer .blog-filter-btn.active').data('filter');
      if (activeFilter === 'all') {
        posts.fadeIn(250);
      } else {
        posts.each(function () {
          if ($(this).data('category') === activeFilter) {
            $(this).fadeIn(250);
          } else {
            $(this).fadeOut(200);
          }
        });
      }
      return;
    }

    posts.each(function () {
      const title = $(this).find('.blog-grid-title').text().toLowerCase();
      const excerpt = $(this).find('.blog-grid-body p, .blog-grid-excerpt').text().toLowerCase();
      if (title.indexOf(query) !== -1 || excerpt.indexOf(query) !== -1) {
        $(this).fadeIn(250);
      } else {
        $(this).fadeOut(200);
      }
    });
  });

  // 18. Blog Table of Contents Smooth Scroll & Active Tracking
  $('.toc-list a[href^="#"]').on('click', function (e) {
    const targetId = $(this).attr('href');
    const targetElement = $(targetId);
    if (targetElement.length) {
      e.preventDefault();
      $('.toc-list a').removeClass('active');
      $(this).addClass('active');
      $('html, body').stop().animate(
        {
          scrollTop: targetElement.offset().top - 110
        },
        500
      );
    }
  });

  // TOC Scrollspy indicator
  if ($('.toc-list').length) {
    $(window).on('scroll', function () {
      const scrollPos = $(window).scrollTop() + 140;
      let sections = $('.toc-list a[href^="#"]').map(function () {
        return $(this).attr('href');
      }).get();

      if (!sections.length) {
        sections = ['#psychology', '#branding', '#curation', '#timing'];
      }

      sections.forEach(function (secId) {
        const el = $(secId);
        if (el.length) {
          const top = el.offset().top;
          const nextSec = el.nextAll('h2').first();
          const bottom = nextSec.length ? nextSec.offset().top : top + 1000;

          if (scrollPos >= top && scrollPos < bottom) {
            $('.toc-list a').removeClass('active');
            $('.toc-list a[href="' + secId + '"]').addClass('active');
          }
        }
      });
    });
  }

  // 19. Blog Pagination Interaction
  $('.blog-page-btn').not('.next-btn').on('click', function () {
    $('.blog-page-btn').not('.next-btn').removeClass('active');
    $(this).addClass('active');
    $('html, body').animate({ scrollTop: $('#blogPostsGrid').offset().top - 120 }, 400);
  });

  // 20. AOS (Animate On Scroll) Initialization
  if (typeof AOS !== 'undefined') {
    AOS.init({
      duration: 850,
      easing: 'ease-out-cubic',
      once: true,
      offset: 50,
      delay: 40
    });

    $(window).on('load', function () {
      AOS.refresh();
    });
  }

  // 21. Allow clicking desktop dropdown parent link to navigate while hover opens submenu
  $('.site-header .nav-item.dropdown > .dropdown-toggle').on('click', function (e) {
    if (window.innerWidth >= 992) {
      const href = $(this).attr('href');
      if (href && href !== '#' && href.indexOf('#') !== 0) {
        window.location.href = href;
      }
    }
  });
  });
})(jQuery);



