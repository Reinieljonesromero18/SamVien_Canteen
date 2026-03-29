  <!-- Core -->
  <script src="assets/vendor/jquery/dist/jquery.min.js"></script>
  <script src="assets/vendor/bootstrap/dist/js/bootstrap.bundle.min.js"></script>
  <script src="assets/js/argon.js?v=1.0.0"></script>
  <script src="assets/vendor/chart.js/dist/Chart.min.js"></script>
  <script src="assets/vendor/chart.js/dist/Chart.extension.js"></script>
  <script>
    // Custom dropdown handling
    document.addEventListener('DOMContentLoaded', function() {
        // Get the dropdown toggle and menu
        const dropdownToggle = document.querySelector('.nav-item.dropdown .nav-link');
        const dropdownMenu = document.querySelector('.nav-item.dropdown .dropdown-menu');
        
        if (dropdownToggle && dropdownMenu) {
            let isOpen = false;
            
            // Toggle dropdown on click
            dropdownToggle.addEventListener('click', function(e) {
                e.preventDefault();
                e.stopPropagation();
                isOpen = !isOpen;
                
                if (isOpen) {
                    dropdownMenu.classList.add('show');
                    dropdownMenu.style.display = 'block';
                    dropdownToggle.setAttribute('aria-expanded', 'true');
                } else {
                    dropdownMenu.classList.remove('show');
                    dropdownMenu.style.display = 'none';
                    dropdownToggle.setAttribute('aria-expanded', 'false');
                }
            });
            
            // Prevent dropdown from closing when clicking inside
            dropdownMenu.addEventListener('click', function(e) {
                e.stopPropagation();
            });
            
            // Close dropdown when clicking outside
            document.addEventListener('click', function(e) {
                if (!dropdownToggle.contains(e.target) && !dropdownMenu.contains(e.target)) {
                    isOpen = false;
                    dropdownMenu.classList.remove('show');
                    dropdownMenu.style.display = 'none';
                    dropdownToggle.setAttribute('aria-expanded', 'false');
                }
            });
        }
    });
  </script>
  <script>
    $(document).ready(function() {
      // Fix for profile dropdown persistence
      var dropdownOpen = false;
      
      $('.nav-item.dropdown').on({
        'show.bs.dropdown': function() {
          dropdownOpen = true;
        },
        'hide.bs.dropdown': function(e) {
          if(dropdownOpen) {
            dropdownOpen = false;
            e.preventDefault();
          }
        }
      });
      
      // Close dropdown only when clicking outside
      $(document).on('click', function(e) {
        if(!$(e.target).closest('.nav-item.dropdown').length) {
          dropdownOpen = false;
          $('.nav-item.dropdown .dropdown-menu').removeClass('show');
        }
      });
      
      // Ensure dropdown items are clickable
      $('.dropdown-menu a').on('click', function(e) {
        e.stopPropagation();
        window.location = $(this).attr('href');
      });
    });
  </script>