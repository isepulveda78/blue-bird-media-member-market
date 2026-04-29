(function ($) {
  function bindProductImageControls() {
    var $imageIdField = $("#bluebird_member_market_product_image_id");
    var $preview = $("[data-bluebird-member-market-product-image-preview]");
    var $selectButton = $("[data-bluebird-member-market-select-image]");
    var $clearButton = $("[data-bluebird-member-market-clear-image]");

    if (
      !$imageIdField.length ||
      !$preview.length ||
      !$selectButton.length ||
      !$clearButton.length ||
      !wp ||
      !wp.media
    ) {
      return;
    }

    var frame;

    function setPreview(image) {
      if (!image || !image.url) {
        $imageIdField.val("");
        $preview.empty().hide();
        $clearButton.hide();
        $selectButton.text("Select Image");
        return;
      }

      $imageIdField.val(image.id || "");
      $preview
        .html(
          '<img src="' +
            image.url +
            '" alt="Product image preview" style="display:block;max-width:220px;height:auto;border-radius:18px;border:1px solid rgba(45,140,255,0.15);" />'
        )
        .show();
      $clearButton.show();
      $selectButton.text("Replace Image");
    }

    $selectButton.on("click", function (event) {
      event.preventDefault();

      if (frame) {
        frame.open();
        return;
      }

      frame = wp.media({
        title: "Select Product Image",
        button: {
          text: "Use this image",
        },
        multiple: false,
        library: {
          type: "image",
        },
      });

      frame.on("select", function () {
        var attachment = frame.state().get("selection").first();
        if (!attachment) {
          return;
        }

        var data = attachment.toJSON();
        var imageUrl = data.url;

        if (
          data.sizes &&
          data.sizes.large &&
          data.sizes.large.url
        ) {
          imageUrl = data.sizes.large.url;
        }

        setPreview({
          id: data.id,
          url: imageUrl,
        });
      });

      frame.open();
    });

    $clearButton.on("click", function (event) {
      event.preventDefault();
      setPreview(null);
    });
  }

  function bindPrivateDownloadControls() {
    var $clearField = $("#bluebird_member_market_product_clear_private_file");
    var $label = $("[data-bluebird-member-market-download-label]");
    var $clearButton = $("[data-bluebird-member-market-clear-download]");
    var $uploadField = $("#bluebird_member_market_product_private_upload");

    if (
      !$clearField.length ||
      !$label.length ||
      !$clearButton.length ||
      !$uploadField.length
    ) {
      return;
    }

    function setLabel(text) {
      $label.text("Selected file: " + text);
    }

    $clearButton.on("click", function (event) {
      event.preventDefault();
      $clearField.val("1");
      $uploadField.val("");
      setLabel("No file selected yet.");
    });

    $uploadField.on("change", function () {
      if (this.files && this.files.length > 0) {
        $clearField.val("0");
        setLabel(this.files[0].name);
      }
    });
  }

  $(function () {
    bindProductImageControls();
    bindPrivateDownloadControls();
  });
})(jQuery);
