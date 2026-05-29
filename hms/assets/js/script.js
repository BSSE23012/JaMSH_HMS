// assets/js/script.js

document.addEventListener('DOMContentLoaded', function() {
    // Initialize Bootstrap tooltips (if you use them)
    var tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'));
    var tooltipList = tooltipTriggerList.map(function (tooltipTriggerEl) {
      return new bootstrap.Tooltip(tooltipTriggerEl);
    });

    // Initialize Bootstrap popovers (if you use them)
    var popoverTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="popover"]'));
    var popoverList = popoverTriggerList.map(function (popoverTriggerEl) {
      return new bootstrap.Popover(popoverTriggerEl);
    });

    // Example: Smooth scroll for anchor links (if any)
    // document.querySelectorAll('a[href^="#"]').forEach(anchor => {
    //     anchor.addEventListener('click', function (e) {
    //         e.preventDefault();
    //         const targetId = this.getAttribute('href');
    //         const targetElement = document.querySelector(targetId);
    //         if (targetElement) {
    //             targetElement.scrollIntoView({
    //                 behavior: 'smooth'
    //             });
    //         }
    //     });
    // });

    // Example: Add 'active' class to current nav link (alternative to PHP based active class)
    // This is usually better done server-side with PHP for initial load,
    // but JS can handle it for SPAs or more dynamic client-side routing.
    // const currentLocation = window.location.href;
    // const navLinks = document.querySelectorAll('.navbar-nav .nav-link');
    // navLinks.forEach(link => {
    //     if (link.href === currentLocation) {
    //         link.classList.add('active');
    //         // If it's in a dropdown, also activate the dropdown toggle
    //         const dropdownToggle = link.closest('.dropdown')?.querySelector('.dropdown-toggle');
    //         if (dropdownToggle) {
    //             dropdownToggle.classList.add('active');
    //         }
    //     }
    // });


    // Generic form submission handler (example - might be too generic for complex forms)
    // document.querySelectorAll('form.ajax-submit').forEach(form => {
    //     form.addEventListener('submit', function(event) {
    //         event.preventDefault();
    //         const formData = new FormData(this);
    //         const actionUrl = this.action;
    //         const method = this.method;

    //         fetch(actionUrl, {
    //             method: method,
    //             body: formData
    //         })
    //         .then(response => response.json())
    //         .then(data => {
    //             if (data.success) {
    //                 // Handle success (e.g., show message, redirect, update UI)
    //                 console.log('Form submitted successfully:', data);
    //                 if (data.message) alert(data.message);
    //                 if (data.redirect) window.location.href = data.redirect;
    //             } else {
    //                 // Handle error
    //                 console.error('Form submission error:', data);
    //                 if (data.message) alert('Error: ' + data.message);
    //             }
    //         })
    //         .catch(error => {
    //             console.error('Network or fetch error:', error);
    //             alert('An error occurred. Please try again.');
    //         });
    //     });
    // });

    console.log('Global HMS script.js loaded.');
});

// You can add more specific functions here that are used across multiple pages.
// For page-specific JavaScript, it's often better to include it directly in the
// <script> tags of that PHP/HTML page or link a separate JS file for that page.

// Example: A function to show a Bootstrap toast (requires Bootstrap's JS and CSS)
// function showToast(message, type = 'info', title = 'Notification') {
//     const toastContainer = document.getElementById('toastPlacement'); // Needs a div with this ID in your layout
//     if (!toastContainer) {
//         console.warn('Toast container #toastPlacement not found.');
//         return;
//     }

//     const toastId = 'toast-' + Date.now();
//     const toastHTML = `
//         <div class="toast align-items-center text-white bg-${type} border-0" role="alert" aria-live="assertive" aria-atomic="true" id="${toastId}" data-bs-delay="5000">
//             <div class="d-flex">
//                 <div class="toast-body">
//                     <strong>${title}</strong><br>
//                     ${message}
//                 </div>
//                 <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast" aria-label="Close"></button>
//             </div>
//         </div>
//     `;
//     toastContainer.insertAdjacentHTML('beforeend', toastHTML);
//     const toastElement = document.getElementById(toastId);
//     const toast = new bootstrap.Toast(toastElement);
//     toast.show();
//     // Remove toast from DOM after it's hidden
//     toastElement.addEventListener('hidden.bs.toast', function () {
//         toastElement.remove();
//     });
// }
// Example usage: showToast('Profile updated successfully!', 'success', 'Success!');
// You would need a container in your main layout (e.g., in footer.php before </body>):
// <div class="toast-container position-fixed bottom-0 end-0 p-3" id="toastPlacement" style="z-index: 1090"></div>