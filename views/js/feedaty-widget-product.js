document.addEventListener('DOMContentLoaded', function() {
    if (typeof prestashop !== 'undefined') {
      prestashop.on(
        'updatedProduct',
        function (event) {
          if (event && window.FeedatyWidget && typeof window.FeedatyWidget.init === 'function') {
            window.FeedatyWidget.firstLoad = true;
            window.FeedatyWidget.init();
          }
        }
      );
    }
});
