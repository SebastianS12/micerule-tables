jQuery(document).ready(function($){
  $(".checkUpdate").on('change',function(){
    var checkbox = $(this);
    var id = checkbox.val();
    var checked = checkbox.prop('checked') ? 1 : 0;

    checkbox.prop('disabled', true);
    jQuery.ajax({
      type: 'POST',
      url: my_ajax_obj.ajax_url,
      dataType: 'json',
      data: {
        _ajax_nonce: my_ajax_obj.nonce,
        action: 'updateTable',
        id: id,
        checked: checked,
      },
      success: function (data) {
        if (!data.success) {
          checkbox.prop('checked', !checked);
          alert(data.data && data.data.message ? data.data.message : 'The season table could not be updated.');
        }
      },
      error: function (XMLHttpRequest, textStatus, errorThrown) {
        checkbox.prop('checked', !checked);
        var response = XMLHttpRequest.responseJSON;
        alert(response && response.data && response.data.message ? response.data.message : errorThrown);
      },
      complete: function () {
        checkbox.prop('disabled', false);
      }
    });
  });
});
