(function ($, Drupal) {
  Drupal.behaviors.customLike = {
    attach: function (context, settings) {
      $(".like-button", context).click(function () {
        var nodeId = $(this).data("nodeId");
        var button = $(this);
        $.ajax({
          url: "/custom_like/like/" + nodeId,
          method: "POST",
          success: function (response) {
            console.log(response.likes)
            button.text("Like [" + response.likes + "]");
          },
        });
      });
    },
  };
})(jQuery, Drupal);
