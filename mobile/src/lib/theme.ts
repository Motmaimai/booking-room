// Bộ nhận diện "Hộ chiếu xê dịch", cùng màu với tailwind.config.js của web.
export const colors = {
  paper: '#FBF6EE',
  paperLight: '#FFFDF9',
  paperDark: '#F3E9D8',
  line: '#E6D5BA',
  ink: '#14213D',
  inkDeep: '#0E1830',
  muted: '#5E6679',
  rose: '#E11D48',
  gold: '#E0A526',
  goldDark: '#8A6208',
  teal: '#1F8A8A',
  white: '#FFFFFF',
} as const;

export const fonts = {
  display: 'Fraunces_600SemiBold',
  displayItalic: 'Fraunces_600SemiBold_Italic',
  hand: 'PatrickHand_400Regular',
  body: 'BeVietnamPro_400Regular',
  medium: 'BeVietnamPro_500Medium',
  bold: 'BeVietnamPro_700Bold',
} as const;

export const radius = { card: 6, button: 12 } as const;
