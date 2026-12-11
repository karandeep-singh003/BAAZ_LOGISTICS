// ALL website text and brand details live here, so the client can edit them in one place.
// Anything in [SQUARE BRACKETS] is a placeholder waiting for real information from BAAZ LOGISTICS.

export const BRAND = {
  name: 'BAAZ',
  sub: 'LOGISTICS',
  // printed on every container side. Replace with the real registered business address.
  containerAddress: '[PLACEHOLDER BUSINESS ADDRESS]',
  // fleet colours (container + accent). Hex values.
  containerColor: '#0a2a6e',
  letteringColor: '#f4f4f1',
};

export const CONTENT = {
  nav: [
    { label: 'Home', href: '#top' },
    { label: 'About', href: '#about' },
    { label: 'Contact', href: '#contact' },
  ],
  // captions shown while the hero truck story plays (progress ranges are 0..1 of the scroll story)
  story: [
    { from: 0.0, to: 0.06, kicker: 'BAAZ LOGISTICS', title: 'Built for the long road.', body: 'Scroll to follow one of our trucks home.' },
    { from: 0.12, to: 0.27, kicker: 'On the highway', title: 'Every load, every mile.', body: '' },
    { from: 0.39, to: 0.5, kicker: 'Arriving', title: 'BAAZ LOGISTICS', body: '' },
    { from: 0.52, to: 0.62, kicker: 'Secure entry', title: 'One gate. Every truck accounted for.', body: '' },
    { from: 0.76, to: 0.93, kicker: 'Docking', title: 'Backed in. Bay 03. Right on time.', body: '' },
    { from: 0.95, to: 1.01, kicker: 'Home base', title: 'The BAAZ fleet.', body: 'Scroll on to get in touch.' },
  ],
  about: {
    heading: 'About BAAZ LOGISTICS',
    paragraphs: [
      '[PLACEHOLDER] A short introduction to BAAZ LOGISTICS: who you are, where you operate and what you move.',
      '[PLACEHOLDER] Services, coverage area, fleet size and certifications - to be provided by the client.',
    ],
  },
  contact: {
    heading: 'Contact',
    lines: [
      { label: 'Address', value: '[PLACEHOLDER BUSINESS ADDRESS]' },
      { label: 'Phone', value: '[PLACEHOLDER PHONE]' },
      { label: 'Email', value: '[PLACEHOLDER EMAIL]' },
    ],
  },
  footer: '© BAAZ LOGISTICS. All rights reserved.',
};
