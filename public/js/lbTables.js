/**
* Draws the chart of the current season, the page contains its data.
* Calls 'lbTables' to collect the html and chart data of another season and displays everything
*
*/
jQuery(document).ready(function($){
  google.charts.load('current', {'packages':['corechart']});
  var chartDataJson = "";
  var chartMobileLegendHtml = "";
  var isChartLoaded = false;

  if($("#chart").length){
    //the tables would cover it inside the bar with the season select
    $("#spinner-div").appendTo("body");

    //Google Charts waits until the page is loaded completely, the tables don't have to
    google.charts.setOnLoadCallback(function(){
      isChartLoaded = true;
      showChart();
    });

    //The page shows the current season. Browsers can restore another selection when a page is reloaded
    if($("#seasonSelect").val().split("/")[0] === miceruleCurrentSeason.seasonStartDate){
      chartDataJson = miceruleCurrentSeason.chart;
      chartMobileLegendHtml = miceruleCurrentSeason.chartLegend;
    }else{
      appendLeaderBoardData();
    }

    //makes Chart responsive
    $(window).resize(showChart);

    $("#seasonSelect").on('change',function(){
      appendLeaderBoardData();
    });

    //link of the cup winners, shown while the current season has none. The seasons are sorted from newest to oldest
    $(document).on('click', '.previous-season', function(event){
      event.preventDefault();
      var cups = document.getElementById("lbCups");
      var position = cups.getBoundingClientRect().top;
      $("#seasonSelect").prop("selectedIndex", 1);
      //the other tables change their height, stay at the cup winners
      appendLeaderBoardData(function(){
        window.scrollBy({top: document.getElementById("lbCups").getBoundingClientRect().top - position, behavior: "instant"});
      });
    });
  }

  function appendLeaderBoardData(onLoaded){
    var time = $("#seasonSelect").val();
    $("#spinner-div").show();
    jQuery.ajax({
      type: 'POST',
      url: my_ajax_obj.ajax_url,
      data: {
        _ajax_nonce: my_ajax_obj.nonce,
        action: 'lbTables',
        time: time,
      },
      success: function (data) {
        showLeaderBoardData(data);
        if(typeof onLoaded === "function") onLoaded();
      },
      error: function (XMLHttpRequest, textStatus, errorThrown) {
        alert(errorThrown);
      },
      complete: function () {
        $("#spinner-div").hide();
      }
    });
  }

  function showLeaderBoardData(data){
    var parts = data.split("||");
    $("#lbTopTwenty").replaceWith(parts[0]);
    $("#lbBIS").replaceWith(parts[1]);
    $("#lbVarieties").replaceWith(parts[2]);
    chartDataJson = parts[3];
    chartMobileLegendHtml = parts[4];
    $("#lbSectionLeaders").replaceWith(parts[5]);
    $("#lbCups").replaceWith(parts[6]);

    if(window.innerWidth<767){
      $(window).trigger('resize');
    }else{
      showChart();
    }
  }

  //The data or Google Charts can be loaded first
  function showChart(){
    if(!isChartLoaded || chartDataJson === "") return;

    drawChart(chartDataJson);
    if(window.innerWidth<767) $("#chart").append(chartMobileLegendHtml);
  }

  //draws Chart with the data from the lbTables ajax call
  function drawChart(chartDataJson) {
    var chartData = JSON.parse(chartDataJson)
  
    // Create the data table.
    var data = new google.visualization.DataTable();
    data.addColumn('string', 'name');
    data.addColumn('number', 'wins');
    var colours={};
    var circleFill = []
    for(var i=0;i<chartData.length;i++){
      data.addRow([chartData[i]['variety_name'], parseInt(chartData[i]['times_won'])]);
      colours[i] = { color: chartData[i]['colour']};
      circleFill.push(chartData[i]['css_class']);
    }
  
  
    // Set chart options
    var options = {'width':"100%",
    'height':600,
    pieSliceText:'none',
    pieSliceTextStyle:{fontName: 'Bree Serif', fontSize: 25},
    slices:{},
    chartArea:{width:'100%',height:'80%', top: 0},
    pieSliceBorderColor:'white',
    backgroundColor:'transparent',
    enableInteractivity: 'false',
    legend: {position: "labeled",alignment:"center",textStyle: {fontName: 'Bree Serif', fontSize: 16, color:'white'}},
    'pieHole': 0.4};

  
    for(var index in colours){
      options.slices[index]= colours[index];
    }
    // Instantiate and draw our chart, passing in some options.
    var chart = new google.visualization.PieChart(document.getElementById('chart'));
  
    google.visualization.events.addListener(chart, 'ready', function () {
      var iteration = 0;
      $("#chart").find("svg").find("circle").each(function () {
        $(this).attr("class",circleFill[iteration]);
        loadIcon(circleFill[iteration]);
        iteration++;
      });
    });
  
    chart.draw(data, options);
  }

  //The page contains a pattern for each breed icon, only those in the chart are needed
  function loadIcon(id){
    var pattern = document.getElementById(id);
    var image = pattern ? pattern.querySelector("image[data-href]") : null;
    if(!image) return;

    image.setAttribute("href", image.getAttribute("data-href"));
    image.removeAttribute("data-href");
  }
});
