import Highcharts from 'highcharts';
import type { Options } from 'highcharts';
import { computed } from 'vue';

export const usePieChartOptions = (data: { name: string; y: number }[], title: string) => {
  return computed<Options>(() => {
    // If no data is provided, set a default entry
    const safeData = data.length ? data : [{ name: 'No Data', y: 0 }];
    const total = safeData.reduce((sum, item) => sum + item.y, 0);

    const pastelColors = [
      '#64bee7', '#d3f495', '#ffb3b4', '#ffca7a', '#fff58a',
        '#75dcce', '#97e7af', '#acf1e8', '#fec3f6', '#a88beb',
        '#ff9782'
    ];

    const colors = pastelColors
      .sort(() => Math.random() - 0.5)
      .slice(0, safeData.length);

    const coloredData = safeData.map((item, index) => ({
      ...item,
      color: colors[index]
    }));

    return {
      chart: {
        type: 'pie',
        backgroundColor: 'transparent',
        height: window.innerHeight * 0.3,
        events: {
          render: function () {
            const chart = this as Highcharts.Chart & { customLabel?: Highcharts.SVGElement };
            const series = chart.series[0];

            if (chart.customLabel) {
              chart.customLabel.destroy();
            }

            chart.customLabel = chart.renderer.label(
              `Total<br/><strong>${total}</strong>`,
              0,
              0
            )
              .css({
                color: '#000',
                textAnchor: 'middle'
              })
              .add();

            const x = series.center[0] + chart.plotLeft;
            const y = series.center[1] + chart.plotTop - (Number(chart.customLabel.attr('height')) || 0) / 2;

            chart.customLabel.attr({ x, y });
            chart.customLabel.css({
              fontSize: `${series.center[2] / 12}px`
            });
          }
        }
      },
      credits: { enabled: false },
      accessibility: {
        point: {
          valueSuffix: '%'
        }
      },
      title: { text: title },
      tooltip: {
        pointFormat: '<b>{point.y}</b>'
      },
      legend: { enabled: true },
      plotOptions: {
        series: {
          allowPointSelect: true,
          cursor: 'pointer',
          borderRadius: 8,
          dataLabels: [
            {
              enabled: true,
              distance: -15,
              format: '{point.percentage:.0f}%',
              style: {
                fontSize: '0.9em'
              }
            }
          ],
          showInLegend: true
        }
      },
      series: [
        {
          type: 'pie',
          name: title,
          colorByPoint: true,
          innerSize: '60%',
          data: coloredData
        } as Highcharts.SeriesPieOptions
      ]
    };
  });
};
