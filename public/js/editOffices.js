jQuery(document).ready(function($){
  var offices = $(".micerule-offices input[name='micerule_offices[]']");
  var executive = $(".micerule-offices input[name='micerule_is_executive']");
  var executiveWithoutOffice = $(".micerule-offices input[name='micerule_offices_user']").data("executiveFlag") == 1;

  executive.on('change', function(){
    executiveWithoutOffice = executive.prop('checked');
  });

  //Everyone who holds one of these offices is on the Executive Committee
  offices.on('change', function(){
    var holdsExecutiveOffice = offices.filter(":checked[data-executive]").length > 0;
    executive.prop('disabled', holdsExecutiveOffice).prop('checked', holdsExecutiveOffice || executiveWithoutOffice);
  });

  $(".micerule-offices").on('click', ".unassign-office", function(){
    var button = $(this);
    var row = button.closest("li");
    var holder = button.closest(".office-holder");
    var holderName = holder.contents().first().text().trim();
    var officeName = row.find("label").text();

    if(!confirm("Unassign " + holderName + " as " + officeName + "?")) return;

    button.prop('disabled', true);
    $.ajax({
      type: 'DELETE',
      url: getRoute("offices"),
      beforeSend: function ( xhr ) {
        xhr.setRequestHeader( 'X-WP-Nonce', miceruleOffices.nonce );
      },
      contentType: 'application/json',
      data: JSON.stringify({
        office: button.data("office"),
        userID: button.data("userId"),
      }),
      success: function (data) {
        holder.remove();
        row.find("input[type=checkbox]").prop('disabled', !data.hasFreeSeat);
      },
      error: function (XMLHttpRequest, textStatus, errorThrown) {
        button.prop('disabled', false);
        alert(holderName + " could not be unassigned. " + errorThrown);
      }
    });
  });
});
