import Highcharts from 'highcharts';

export function useAreaChartOptions(series: { name: string, data: [number, number][] }[], chartTitle: string) {
  // Ensure that at least one series is present, even if the data is empty
  const safeSeries = series.map(s => ({
    ...s,
    data: s.data.length ? s.data : [[0, 0]],  // Provide a default data point to render the chart
    showInLegend: true
  }));

  // Ensure that the chart will render something even when no series is available
  if (safeSeries.length === 0) {
    safeSeries.push({
      name: 'No Data',
      data: [[0, 0]],  // A single data point with a value of 0
      showInLegend: false
    });
  }

  return {
    chart: {
      type: 'areaspline',
      width: window.innerWidth * 0.65, // Ensure width is dynamically calculated on the client
      backgroundColor: 'transparent',
    },
    title: {
      text: chartTitle,  // Use the dynamic title
    },
    legend: {
      layout: 'vertical',
      align: 'left',
      verticalAlign: 'top',
      x: 120,
      y: 70,
      floating: true,
      borderWidth: 1,
      backgroundColor: 'transparent',
    },
    xAxis: {
      title: {
        text: 'Hour of Day',
      },
      min: 7,
      max: 20,
      tickInterval: 1,
      allowDecimals: false,
      labels: {
        formatter: function (this: Highcharts.AxisLabelsFormatterContextObject) {
          const hour = this.value;
          const isPM = Number(hour) >= 12;
          const hour12 = Number(hour) % 12 || 12; // Convert 24-hour to 12-hour format
          const amPm = isPM ? 'PM' : 'AM';
          return `${hour12} ${amPm}`;
        },
      },
      plotBands: [
        {
          from: 7,
          to: 20,
          color: 'rgba(68, 170, 213, .2)',
          label: {
            text: 'Active Hours',
            style: {
              color: '#606060',
            },
          },
        },
      ],
    },
    yAxis: {
      title: {
        text: 'Number of Vehicles',
      },
      min: 0,
      max: 10,
      tickInterval: 2,
      allowDecimals: false,
    },
    tooltip: {
      shared: true,
      formatter: function (this: Highcharts.Point) {
        const points = this.points as Highcharts.Point[];

        // Extract the hour and minute from x (the x-axis value, which is a float)
        const hour = Math.floor(points[0].x as number);
        const minute = Math.round((points[0].x as number - hour) * 60); // Convert the decimal part into minutes
        const isPM = hour >= 12;
        const hour12 = hour % 12 || 12;
        const amPm = isPM ? 'PM' : 'AM';
        const timeString = `${hour12}:${minute < 10 ? '0' : ''}${minute} ${amPm}`;

        // Generate the tooltip content
        return `<b>${timeString}</b><br>` + points.map((p) => `${p.series.name}: ${p.y}`).join('<br>');
      },
    },
    credits: {
      enabled: false,
    },
    plotOptions: {
      areaspline: {
        fillOpacity: 0.5,
      },
    },
    series: safeSeries as Highcharts.SeriesOptionsType[],
  };
}
