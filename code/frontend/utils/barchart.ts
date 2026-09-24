import Highcharts from 'highcharts';
import type { Options } from 'highcharts';
import { computed } from 'vue';

export const useBarChartOptions = (
  data: { name: string; y: number }[],
  title: string
) => {
  // Use default data when no data is provided
  const defaultData = data.length ? data : [{ name: 'No Data', y: 0 }];
  
  return computed<Options>(() => {
    let pastelColors = [
        '#64bee7', '#d3f495', '#ffb3b4', '#ffca7a', '#fff58a',
        '#75dcce', '#97e7af', '#acf1e8', '#fec3f6', '#a88beb',
        '#ff9782'
      ];

    pastelColors = pastelColors.sort(() => Math.random() - 0.5);

    // If no data, we still apply color to the default "No Data" entry
    const coloredData = defaultData.map((item, index) => ({
      ...item,
      color: pastelColors[index % pastelColors.length]
    }));

    return {
      chart: {
        type: 'column',
        backgroundColor: 'transparent',
        height: window.innerHeight * 0.3,
        style: {
          fontFamily: 'Inter, sans-serif'
        },
        spacingBottom: 30
      },
      title: {
        text: title,
        align: 'center',
        style: {
          fontSize: '18px',
          fontWeight: '600',
          color: '#333'
        }
      },
      xAxis: {
        type: 'category',
        title: {
          text: null
        },
        labels: {
          rotation: -30,
          style: {
            fontSize: '13px',
            color: '#666'
          }
        },
        lineColor: '#e0e0e0'
      },
      yAxis: {
        min: 50,
        max: 200,
        tickInterval: 50,
        allowDecimals: false,
        title: {
          text: 'Vehicle Count',
          style: {
            color: '#888',
            fontWeight: '500'
          }
        },
        gridLineColor: '#f0f0f0',
        labels: {
          style: {
            color: '#666'
          }
        }
      },
      tooltip: {
        useHTML: true,
        backgroundColor: 'white',
        borderColor: '#ddd',
        borderRadius: 8,
        style: {
          fontSize: '14px'
        },
        pointFormat: '<b>{point.y}</b> vehicles'
      },
      legend: {
        enabled: false
      },
      plotOptions: {
        column: {
          borderRadius: 8,
          pointPadding: 0.2,
          borderWidth: 0,
          groupPadding: 0.15,
          dataLabels: {
            enabled: true,
            format: '{point.y}',
            style: {
              color: '#333',
              fontWeight: '500',
              textOutline: 'none'
            }
          }
        },
        series: {
          animation: {
            duration: 600
          }
        }
      },
      series: [
        {
          name: 'Vehicle Count',
          type: 'column',
          data: coloredData
        }
      ],
      credits: {
        enabled: false
      },
      exporting: {
        enabled: false
      }
    };
  });
};
