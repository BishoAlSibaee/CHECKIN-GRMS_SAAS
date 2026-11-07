// what the operator reads for the flags the server gives (admin: attention)
export const ATTENTION: Record<string, { text: string; level: 'bad' | 'warn' }> = {
  stopped: { text: 'Stopped', level: 'warn' },
  numbers_old: { text: 'Numbers are old', level: 'warn' },
  pms_review: { text: 'PMS: needs a decision', level: 'bad' },
  pms_backlog: { text: 'PMS: many events wait', level: 'bad' },
  tablets_offline: { text: 'Tablets are offline', level: 'bad' },
  not_compared: { text: 'PMS: not compared for 2 days', level: 'warn' },
};

export const MODE_TEXT: Record<string, string> = { off: 'off', shadow: 'shadow', live: 'live' };
