/** How to use a key, by platform slug. A platform that is not listed gets the general steps. */
const STEPS: Record<string, string[] | undefined> = {
  steam: [
    'Open Steam and sign in.',
    'Choose "Games" in the top menu, then "Activate a Product on Steam".',
    'Enter the key and follow the steps on the screen.',
  ],
  'xbox-live': [
    'Sign in at redeem.microsoft.com with your Microsoft account.',
    'Enter the 25-character code.',
    'Confirm, and find the product in your library or balance.',
  ],
  psn: [
    'Open PlayStation Store and sign in.',
    'Choose your profile picture, then "Redeem Codes".',
    'Enter the code and confirm.',
  ],
  nintendo: [
    'Open Nintendo eShop and choose the account to use.',
    'Choose "Enter Code" in the menu.',
    'Enter the code and confirm.',
  ],
  gog: ['Sign in at gog.com/redeem.', 'Enter the code and confirm.', 'Find the game in your GOG library.'],
}

const GENERAL_STEPS = [
  'Sign in to your account on the platform.',
  'Find the page for redeeming a code or key.',
  'Enter the key and follow the steps on the screen.',
]

export function activationSteps(platformSlug: string): string[] {
  return STEPS[platformSlug] ?? GENERAL_STEPS
}
