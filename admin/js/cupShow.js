/**
* Cup show box of the event editor: shows the cups of the selected cup show
*/
jQuery(document).ready(function($){
  var flag = $("#isCupShow");
  var showSelect = $("#cupShowSelect");
  if(!flag.length) return;

  //The guess follows the date until a show is chosen or saved
  var isGuess = showSelect.data("saved") != 1;

  flag.on("change", update);
  showSelect.on("change", function(){
    isGuess = false;
    update();
  });
  //Events Manager fills the hidden date fields without an event
  $("#em-event-when, #em-form-when").on("change input focusout", function(){
    setTimeout(update, 100);
  });

  update();

  function update(){
    if(isGuess) guessShow();

    var isCupShow = flag.prop("checked");
    showSelect.toggle(isCupShow);
    $("#cupWinners").toggle(isCupShow);

    $(".cup-show-cups").each(function(){
      var isSelected = isCupShow && $(this).data("show") === showSelect.val();
      //disabled menus are not submitted
      $(this).toggle(isSelected).find(".cup-winner-select").prop("disabled", !isSelected);
      if(isSelected) $(this).find(".cup-winner-select:not(.select2-hidden-accessible)").each(addFanciers);
    });
  }

  function guessShow(){
    var date = $("[name='event_start_date']").first().val();
    if(!/^\d{4}-\d{2}/.test(date || "")) return;

    var month = String(parseInt(date.substring(5, 7), 10));
    showSelect.find("option").each(function(){
      if(String($(this).data("months")).split(",").indexOf(month) !== -1) showSelect.val($(this).val());
    });
  }

  function addFanciers(){
    var select = $(this);
    var winner = select.val();
    $("#cupFancierOptions").contents().clone().filter("option").each(function(){
      if(this.value !== winner) select.append(this);
    });
    select.select2({width: "250px"});
  }
});
