/**
 * Bản đồ tem Việt Nam: mỗi tỉnh là một con tem, xếp theo vị trí tương đối thành hình chữ S.
 * Khóa là slug tỉnh trong ProvinceSeeder của backend; giá trị là [hàng, cột, chữ viết tắt].
 */
export const TILES: Record<string, [row: number, column: number, code: string]> = {
  hagiang: [0, 3, 'HG'], caobang: [0, 4, 'CB'],
  laichau: [1, 0, 'LC'], laocai: [1, 1, 'LCa'], yenbai: [1, 2, 'YB'], tuyenquang: [1, 3, 'TQ'], backan: [1, 4, 'BK'], langson: [1, 5, 'LS'],
  dienbien: [2, 0, 'ĐB'], sonla: [2, 1, 'SL'], phutho: [2, 2, 'PT'], vinhphuc: [2, 3, 'VP'], thainguyen: [2, 4, 'TN'], bacgiang: [2, 5, 'BG'], quangninh: [2, 6, 'QN'],
  hoabinh: [3, 2, 'HB'], hanoi: [3, 3, 'HN'], bacninh: [3, 4, 'BN'], haiduong: [3, 5, 'HD'], haiphong: [3, 6, 'HP'],
  hanam: [4, 3, 'HNa'], hungyen: [4, 4, 'HY'], thaibinh: [4, 5, 'TB'],
  thanhhoa: [5, 2, 'TH'], ninhbinh: [5, 3, 'NB'], namdinh: [5, 4, 'NĐ'],
  nghean: [6, 2, 'NA'],
  hatinh: [7, 3, 'HT'],
  quangbinh: [8, 3, 'QB'],
  quangtri: [9, 4, 'QT'],
  hue: [10, 4, 'Huế'], danang: [10, 5, 'ĐN'],
  quangnam: [11, 5, 'QNa'], quangngai: [11, 6, 'QNg'],
  kontum: [12, 5, 'KT'], binhdinh: [12, 6, 'BĐ'],
  gialai: [13, 5, 'GL'], phuyen: [13, 6, 'PY'],
  daklak: [14, 5, 'ĐL'], khanhhoa: [14, 6, 'KH'],
  binhphuoc: [15, 3, 'BP'], daknong: [15, 4, 'ĐNo'], dalat: [15, 5, 'ĐLạt'], ninhthuan: [15, 6, 'NT'],
  tayninh: [16, 2, 'TNi'], binhduong: [16, 3, 'BD'], dongnai: [16, 4, 'ĐNa'], binhthuan: [16, 5, 'BT'],
  longan: [17, 2, 'LA'], saigon: [17, 3, 'SG'], vungtau: [17, 4, 'VT'],
  angiang: [18, 0, 'AG'], dongthap: [18, 1, 'ĐT'], tiengiang: [18, 2, 'TG'], bentre: [18, 3, 'BTr'],
  kiengiang: [19, 0, 'KG'], cantho: [19, 1, 'CT'], vinhlong: [19, 2, 'VL'], travinh: [19, 3, 'TV'],
  haugiang: [20, 1, 'HGi'], soctrang: [20, 2, 'ST'],
  camau: [21, 0, 'CM'], baclieu: [21, 1, 'BL'],
};

export const ROWS = 22;
export const COLUMNS = 9;

/** Hai quần đảo luôn có mặt trên bản đồ, không tính vào số tỉnh cần đi. */
export const ARCHIPELAGOS = [
  { name: 'Hoàng Sa', row: 10, column: 7 },
  { name: 'Trường Sa', row: 17, column: 7 },
];
