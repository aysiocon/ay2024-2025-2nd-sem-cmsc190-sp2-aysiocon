export function toPHISOString(date: Date): string {
    const offset = -8 * 60; // Manila is UTC+8
    const phTime = new Date(date.getTime() + offset * 60 * 1000);
    return phTime.toISOString().split('T')[0];
  }