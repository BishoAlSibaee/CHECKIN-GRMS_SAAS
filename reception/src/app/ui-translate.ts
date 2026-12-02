import { Translates } from './Translates';
import { MESSAGES } from './ui-translate-messages';

/**
 * The text of the old pages is written in English inside their templates. When the language is Arabic this layer translates every piece of text
 * (text nodes and the placeholder / title / alt / aria-label of the elements) that is EXACTLY one of the phrases of the dictionary below, in the pages
 * and in the dialogs. Text with data inside (a name, a number) is left as it is, it is translated where it is built (Translates.ts).
 * Back to English: the original text is put back.
 *
 * The dictionary = the phrases of Translates.ts (English -> Arabic) + the list here.
 */
const EXTRA: { [en: string]: string } = {
  // ---- common
  'Home': 'الرئيسية', 'Back Home': 'الرئيسية', 'Home Button': 'الرئيسية',
  'Cancel': 'إلغاء', 'Close': 'إغلاق', 'Save': 'حفظ', 'Delete': 'حذف', 'Modify': 'تعديل', 'Add': 'إضافة', 'Select': 'اختيار', 'Done': 'تم',
  'Print': 'طباعة', 'Refresh': 'تحديث', 'GET': 'عرض', 'Send': 'إرسال', 'SET': 'تطبيق', 'OK': 'موافق', 'Yes': 'نعم', 'No': 'لا', 'All': 'الكل', 'Open': 'مفتوح',
  'Status': 'الحالة', 'Date': 'التاريخ', 'Time': 'الوقت', 'Name': 'الاسم', 'Type': 'النوع', 'Total': 'الإجمالي', 'Note': 'ملاحظة', 'Detail': 'التفاصيل',
  'Select an option': 'اختر', 'Select Start Date': 'اختر تاريخ البداية', 'Select End Date': 'اختر تاريخ النهاية', 'select date': 'اختر التاريخ',
  'search field': 'حقل البحث', 'Enter Search Field': 'أدخل نص البحث', 'Search Mode': 'طريقة البحث',
  'logo': 'الشعار', 'QR': 'رمز QR', 'QR Code': 'رمز QR',
  'AR': 'ع', 'EN': 'EN',
  // ---- people / clients
  'Email': 'البريد الإلكتروني', 'First Name': 'الاسم الأول', 'Last Name': 'اسم العائلة', 'Mobile': 'الجوال', 'Mobile Number': 'رقم الجوال', 'id': 'الرقم',
  'ID Number': 'رقم الهوية', 'IdNumber': 'رقم الهوية', 'ID Type': 'نوع الهوية', 'Id Type': 'نوع الهوية',
  'Add Client': 'إضافة عميل', 'Modify Client': 'تعديل العميل', 'New Client': 'عميل جديد', 'OldClient': 'عميل سابق', 'select client': 'اختر العميل', 'Select Client': 'اختر العميل',
  'GET Client': 'عرض العميل', 'By Id Number': 'برقم الهوية', 'By Mobile Number': 'برقم الجوال', 'By Name': 'بالاسم',
  'Guest': 'النزيل', 'Guest Information': 'معلومات النزيل', 'Guest Info': 'معلومات النزيل', 'Guest App': 'تطبيق النزيل', 'Client Name': 'اسم العميل', 'Client Name:': 'اسم العميل:',
  // ---- users
  'Add User': 'إضافة مستخدم', 'Modify User': 'تعديل المستخدم', 'Delete User': 'حذف المستخدم', 'Remove User': 'حذف المستخدم', 'Modify Control': 'تعديل الصلاحيات', 'Modefy Control': 'تعديل الصلاحيات',
  'Control': 'الصلاحيات', 'Department': 'القسم', 'Job Number': 'الرقم الوظيفي', 'JNum': 'الرقم الوظيفي', 'Select User': 'اختر المستخدم',
  'Enter JobNumber': 'أدخل الرقم الوظيفي', 'Enter Password': 'أدخل كلمة المرور', 'Password': 'كلمة المرور', 'LOGIN': 'تسجيل الدخول', 'Login Failed': 'فشل تسجيل الدخول',
  'CHECKIN V2': 'CHECKIN V2', 'Produced By RATCO': 'من إنتاج RATCO', 'New Password': 'كلمة المرور الجديدة', 'Old Password': 'كلمة المرور القديمة',
  'ReEnter new Password': 'أعد إدخال كلمة المرور الجديدة', 'new Passwords Not Equal': 'كلمتا المرور الجديدتان غير متطابقتين',
  // ---- bookings
  'Add Room': 'إضافة غرفة', 'As Room': 'كغرفة', 'As Suite': 'كجناح', 'By Card': 'بالبطاقة', 'By Link': 'بالرابط', 'Check In Date': 'تاريخ الدخول', 'Check Out Date': 'تاريخ الخروج',
  'Check In Room': 'تسجيل دخول الغرفة', 'Enter Nights': 'أدخل عدد الليالي', 'nights': 'ليالي', 'Nights': 'الليالي', 'Nights:': 'الليالي:', 'Guest Control By:': 'تحكم النزيل عن طريق:',
  'Additional Rooms': 'غرف إضافية', 'Suite Rooms': 'غرف الجناح', 'Cancel invoice': 'إلغاء الفاتورة', 'Invoices Total:': 'إجمالي الفواتير:',
  'Laundry Orders': 'طلبات المغسلة', 'Other Orders': 'طلبات أخرى', 'Restaurants Orders': 'طلبات المطعم', 'Card Issuers': 'إصدار البطاقات',
  'Extend': 'تمديد', 'Extend Reservation': 'تمديد الحجز', 'Reservation Number:': 'رقم الحجز:', 'Select New Expire Date': 'اختر تاريخ الانتهاء الجديد',
  'GET Reservations': 'عرض الحجوزات', 'Multi Rooms': 'غرف متعددة', 'Room Or Suite': 'غرفة أو جناح', 'Start Date': 'تاريخ البداية', 'End Date': 'تاريخ النهاية', 'Rating': 'التقييم', 'Get Rating': 'عرض التقييم',
  'Select Reservation': 'اختر الحجز', 'Select Order Status': 'اختر حالة الطلب',
  'Activate now': 'تفعيل الآن', 'Arrives': 'الوصول', 'Leaves': 'المغادرة', 'There are no reservations waiting for their day.': 'لا توجد حجوزات بانتظار موعدها.',
  // ---- buildings / floors / rooms / suites
  'Add Building': 'إضافة مبنى', 'All Buildings': 'كل المباني', 'Building Name': 'اسم المبنى', 'Building Number': 'رقم المبنى', 'Delete Building': 'حذف المبنى', 'Modify Building': 'تعديل المبنى',
  'Enter Building Name': 'أدخل اسم المبنى', 'Enter Building Number': 'أدخل رقم المبنى', 'Select Building': 'اختر المبنى',
  'Add Floor': 'إضافة طابق', 'Add Rooms': 'إضافة غرف', 'All Building Floors': 'كل طوابق المبنى', 'Delete Floor': 'حذف الطابق', 'Floor Number': 'رقم الطابق', 'Select Floor': 'اختر الطابق',
  'Select Room': 'اختر الغرفة', 'Add Rooms Type': 'إضافة نوع غرف', 'All Room Types': 'كل أنواع الغرف', 'Room Type': 'نوع الغرفة', 'Delete Room': 'حذف الغرفة', 'Modify Room': 'تعديل الغرفة',
  'Enter New Room Number': 'أدخل رقم الغرفة الجديد', 'Select RoomType': 'اختر نوع الغرفة', 'Enter Rooms Number': 'أدخل عدد الغرف', 'Enter Room Type': 'أدخل نوع الغرفة', 'Modify Room Type': 'تعديل نوع الغرفة',
  'Add Suite': 'إضافة جناح', 'All Suites': 'كل الأجنحة', 'Select Suite': 'اختر الجناح', 'Send Message To Suite': 'إرسال رسالة إلى الجناح', 'Send Message': 'إرسال رسالة',
  'Delete ?': 'حذف؟', 'Do You Want To Delete It?': 'هل تريد حذفه؟',
  // ---- orders
  'Search Orders By Room': 'البحث عن الطلبات حسب الغرفة', 'Search Orders By Suite': 'البحث عن الطلبات حسب الجناح', 'Search Orders By Client': 'البحث عن الطلبات حسب العميل',
  'Search Orders By Reservation': 'البحث عن الطلبات حسب الحجز', 'Search Orders By Building': 'البحث عن الطلبات حسب المبنى', 'Search Orders By Floor': 'البحث عن الطلبات حسب الطابق',
  'Search Orders By Order Type': 'البحث عن الطلبات حسب نوع الطلب', 'Select Order Type': 'اختر نوع الطلب', 'Order Type': 'نوع الطلب',
  'Order': 'الطلب', 'Order ID': 'رقم الطلب', 'Done At': 'وقت التنفيذ', 'Done By': 'نفّذه', 'UnDone': 'لم يُنفَّذ', 'Both': 'الاثنان', 'No Orders': 'لا توجد طلبات', 'Orders :': 'الطلبات:',
  'Facilities Orders': 'طلبات المنشآت', 'Service Orders': 'طلبات الخدمات', 'Door Opens': 'فتح الأبواب', 'No Opens': 'لا يوجد فتح للأبواب',
  // ---- services (restaurant / coffee / laundry)
  'Add Menu': 'إضافة قائمة', 'Add Meal': 'إضافة وجبة', 'Meals': 'الوجبات', 'Menues': 'القوائم', 'Item': 'الصنف', 'Laundry Items': 'أصناف المغسلة', 'Modify Meal': 'تعديل الوجبة',
  'Modify Laundry Item': 'تعديل صنف المغسلة', 'Enter Item Name': 'أدخل اسم الصنف', 'Enter Item Price': 'أدخل سعر الصنف', 'Enter New Description': 'أدخل الوصف الجديد',
  'Enter New Name': 'أدخل الاسم الجديد', 'Enter New Price': 'أدخل السعر الجديد', 'Facility Side': 'جهة المنشأة', 'Hotel Side': 'جهة الفندق',
  // ---- maintenance
  '(maintenance team)': '(فريق الصيانة)', 'Cancelled': 'ملغى', 'Cancel this request': 'إلغاء هذا الطلب', 'Describe the problem': 'صف المشكلة', 'Hardware': 'أجهزة', 'Software': 'برمجيات',
  'History': 'السجل', 'No requests here.': 'لا توجد طلبات هنا.', 'Normal': 'عادي', 'Urgent': 'عاجل', 'Photos (up to 3, jpg, png or webp)': 'الصور (حتى 3، jpg أو png أو webp)', 'Priority': 'الأولوية',
  'Problem': 'المشكلة', 'Room (empty when the fault is of the whole hotel)': 'الغرفة (اتركها فارغة إن كان العطل في الفندق كله)', 'Sent': 'أُرسل', 'Technician': 'الفني', 'photo': 'صورة',
  // ---- devices monitoring
  'All devices': 'كل الأجهزة', 'All Devices': 'كل الأجهزة', 'All scenarios': 'كل السيناريوهات', 'Control device messages': 'رسائل جهاز التحكم', 'Control device messages (start, errors, restarts)': 'رسائل جهاز التحكم (التشغيل والأخطاء وإعادة التشغيل)',
  'Copied events': 'الأحداث المنسوخة', 'Copy the events of the control device to this page': 'نسخ أحداث جهاز التحكم إلى هذه الصفحة', 'Delete the copies': 'حذف النسخ', 'Device': 'الجهاز', 'Devices': 'الأجهزة',
  'Failed only': 'الفاشل فقط', 'For': 'لـ', 'No control device is registered.': 'لا يوجد جهاز تحكم مسجّل.', 'No events yet. Turn the monitoring on to receive them here.': 'لا توجد أحداث بعد. فعّل المراقبة لتصلك هنا.',
  'OFF (the control device keeps all its events on itself in any case)': 'متوقف (جهاز التحكم يحتفظ بكل أحداثه على نفسه في كل الأحوال)', 'Scenario': 'السيناريو', 'Scenario decisions': 'قرارات السيناريو',
  'Scenarios (all the devices that take part in the scenario are followed)': 'السيناريوهات (تُتابَع كل الأجهزة المشاركة في السيناريو)', 'all, or 101, 102': 'الكل، أو 101، 102',
  '(commands are done in a few seconds and only while the device is running)': '(تُنفَّذ الأوامر خلال ثوانٍ وفقط أثناء عمل الجهاز)', 'Device Id': 'معرّف الجهاز', 'Toggle Active': 'تبديل التفعيل', 'Toggle Status': 'تبديل الحالة',
  'Event': 'الحدث',
  // ---- project settings
  'Set Project Settings': 'إعدادات المشروع', 'A/C Senario': 'سيناريو المكيف', 'Actions Whene Client Back': 'الإجراءات عند عودة النزيل', 'Active': 'مفعّل', 'Inactive': 'غير مفعّل',
  'All rooms of the hotel': 'كل غرف الفندق', 'Booked rooms only': 'الغرف المحجوزة فقط', 'Card Encoder': 'مبرمج البطاقات', 'Checkin Mode': 'وضع الدخول', 'Checkout Mode': 'وضع الخروج', 'Checkout Time': 'وقت الخروج',
  'Current Prepare Time:': 'مدة التجهيز الحالية:', 'Current Time:': 'الوقت الحالي:', 'Current Waite Time:': 'مدة الانتظار الحالية:', 'Current setpoint temperature:': 'درجة الحرارة المضبوطة الحالية:',
  'Modify Checkin Actions': 'تعديل إجراءات الدخول', 'Modify Checkin Mode Time': 'تعديل وقت وضع الدخول', 'Modify Checkout Actions': 'تعديل إجراءات الخروج', 'Modify Checkout Mode Time': 'تعديل وقت وضع الخروج',
  'Modify DoorOpen Warning Wait Time': 'تعديل مدة تحذير الباب المفتوح', 'Modify House Keeping Room Prepare Time': 'تعديل مدة تجهيز الغرفة للتنظيف', 'Modify Setpoint Temperature': 'تعديل درجة الحرارة المضبوطة',
  'Modify Setpoint Wait Time': 'تعديل مدة انتظار الضبط', 'Power Scenario': 'سيناريو الطاقة', 'Poweroff': 'قطع الطاقة', 'Poweroff After Checkout': 'قطع الطاقة بعد الخروج', 'Poweroff When Client in Room': 'قطع الطاقة والنزيل في الغرفة',
  'Run when the guest first opens the door (not at the booking)': 'يُنفَّذ عند أول فتح للباب من النزيل (وليس عند الحجز)',
  'The power goes off when the door was closed and nobody is in the room. Stop it for the whole hotel if something is wrong with it.': 'تُقطع الطاقة عند إغلاق الباب وعدم وجود أحد في الغرفة. أوقفها للفندق كله إن كان فيها خلل.',
  'Set Card Incoder': 'ضبط مبرمج البطاقات', 'Turn A/C Off': 'إطفاء المكيف', 'Turn A/C On': 'تشغيل المكيف', 'Turn Ac On': 'تشغيل المكيف', 'Turn Lights Off': 'إطفاء الإضاءة', 'Turn Lights On': 'تشغيل الإضاءة',
  'Turn Power Off': 'قطع الطاقة', 'Turn Power On': 'تشغيل الطاقة', 'save': 'حفظ', 'Select Theme': 'اختر المظهر',
  // ---- PMS review
  'Another room': 'غرفة أخرى', 'Apply again': 'تطبيق مرة أخرى', 'Apply it again (after the room was linked, for example)': 'تطبيقه مرة أخرى (بعد ربط الغرفة مثلًا)', 'Charge': 'الرسم',
  'Charges the PMS did not take': 'رسوم لم يقبلها PMS', 'Day': 'اليوم', 'Differences found by the nightly comparison': 'فروق وجدتها المقارنة الليلية', 'Dismiss': 'تجاهل',
  'It was posted by hand at the PMS': 'تم ترحيله يدويًا في PMS', 'Not sent to the PMS': 'لم يُرسل إلى PMS', 'Nothing needs a decision.': 'لا شيء يحتاج إلى قرار.', 'Posted by hand': 'رُحّل يدويًا',
  'Reference': 'المرجع', 'Refused by GRMS (what the PMS sent)': 'رفضه GRMS (ما أرسله PMS)', 'Reservation / room': 'الحجز / الغرفة', 'Send again': 'إرسال مرة أخرى', 'Solved': 'تم الحل',
  'This hotel is not linked to a PMS.': 'هذا الفندق غير مربوط بنظام PMS.', 'Tries': 'المحاولات', 'Try again': 'حاول مرة أخرى', 'What': 'ما هو', 'Why': 'السبب',
  'Reservations are managed from the PMS: booking, extending, check-out and room moves are done there.': 'تُدار الحجوزات من نظام PMS: الحجز والتمديد وتسجيل الخروج ونقل الغرف تتم هناك.',
  // ---- reception page
  'Checkout Orders': 'طلبات المغادرة', 'Clean Up Orders': 'طلبات التنظيف', 'Curtains Status': 'حالة الستائر', 'DND': 'عدم الإزعاج', 'Doors Status': 'حالة الأبواب', 'Gateway Status': 'حالة البوابات',
  'Lock Battery And Sensor Status': 'بطارية القفل والحساس', 'Not Ready Rooms': 'غرف غير جاهزة', 'Occupied Rooms': 'الغرف المشغولة', 'Out Of Service Rooms': 'غرف خارج الخدمة', 'Restaurant Orders': 'طلبات المطعم',
  'RoomService Orders': 'طلبات خدمة الغرف', 'Rooms Power Status': 'حالة طاقة الغرف', 'SOS': 'استغاثة', 'SOS Orders': 'طلبات الاستغاثة', 'Toggle Language To Arabic': 'التبديل إلى العربية',
  'Toggle Language To English': 'التبديل إلى الإنجليزية', 'Vacant Rooms': 'الغرف الشاغرة', 'CheckIn': 'تسجيل الدخول', 'door is open': 'الباب مفتوح', 'battery warning': 'تنبيه البطارية', 'room has screen': 'في الغرفة شاشة',
  'power status': 'حالة الطاقة', 'power by card': 'الطاقة بالبطاقة', 'power on': 'الطاقة تعمل', 'sensors': 'الحساسات', 'lock': 'القفل',
  'Cleanup': 'تنظيف', 'Checkout': 'مغادرة', 'Room service': 'خدمة الغرف', 'Laundry': 'مغسلة', 'Restaurant': 'مطعم', 'Offline': 'غير متصل', 'Online': 'متصل', 'online': 'متصل', 'offline': 'غير متصل',
};


const STATES: { [k: string]: string } = { clean: 'نظيفة', dirty: 'متسخة', occupied: 'مشغولة', out_of_order: 'خارج الخدمة', inspected: 'مفحوصة' };

// phrases with data inside: [pattern, builder]
const RULES: [RegExp, (m: RegExpMatchArray) => string][] = [
  [/^Floor No:?\s*(.+)$/i, (m) => 'الطابق رقم: ' + m[1]],
  [/^—\s*(.+)$/, (m) => '— ' + (UiTranslate.translate(m[1]) || m[1])],
  [/^getting Items failed(.*)$/i, (m) => 'فشل جلب الأصناف' + m[1]],
  [/^(\d+)\s+Minutes?$/i, (m) => m[1] + ' دقيقة'],
  [/^PMS (\w+), GRMS (\w+)$/, (m) => 'PMS: ' + (STATES[m[1]] || m[1]) + '، GRMS: ' + (STATES[m[2]] || m[2])],
];

const SKIP_TAGS = new Set(['SCRIPT', 'STYLE', 'MAT-ICON', 'TEXTAREA', 'CODE']);
const ATTRS = ['placeholder', 'title', 'alt', 'aria-label', 'mattooltip'];

export class UiTranslate {

  private static dict: Map<string, string> | null = null
  // original text of what was translated, to put it back when the language goes back to English
  private static originals = new WeakMap<Node, string>()
  private static originalAttrs = new WeakMap<Element, { [a: string]: string }>()
  private static lang = ''
  private static started = false

  private static norm(s: string): string {
    return s.replace(/\s+/g, ' ').trim().replace(/[:.]$/, '').trim().toLowerCase()
  }

  private static build(): Map<string, string> {
    const d = new Map<string, string>()
    new Translates()
    for (const t of Translates.translates) {
      if (t.en && t.ar) { d.set(UiTranslate.norm(t.en), t.ar) }
    }
    for (const k of Object.keys(EXTRA)) { d.set(UiTranslate.norm(k), EXTRA[k]) }
    for (const m of MESSAGES) { d.set(UiTranslate.norm(m[0]), m[1]) }
    return d
  }

  private static isArabic(): boolean { try { return localStorage.getItem('Language') == '2' } catch (e) { return false } }

  // the translation of a text, with its spaces and its closing colon kept; null when the dictionary has no such phrase
  static translate(text: string): string | null {
    if (!UiTranslate.dict) { UiTranslate.dict = UiTranslate.build() }
    const core = UiTranslate.norm(text)
    if (core == '' || !/[a-z]/.test(core)) { return null }
    let ar = UiTranslate.dict.get(core)
    if (ar === undefined) {
      const t = text.replace(/\s+/g, ' ').trim()
      for (const r of RULES) {
        const m = t.match(r[0])
        if (m) { ar = r[1](m); break }
      }
    }
    if (ar === undefined) { return null }
    const lead = text.match(/^\s*/)![0]
    const trail = text.match(/\s*$/)![0]
    const colon = /:\s*$/.test(text) ? ':' : ''
    return lead + ar + colon + trail
  }

  private static textNode(n: Node) {
    const p = n.parentElement
    if (p && SKIP_TAGS.has(p.tagName)) { return }
    const text = n.nodeValue || ''
    if (UiTranslate.isArabic()) {
      const ar = UiTranslate.translate(text)
      if (ar !== null && ar !== text) {
        UiTranslate.originals.set(n, text)
        n.nodeValue = ar
      }
    } else if (UiTranslate.originals.has(n)) {
      n.nodeValue = UiTranslate.originals.get(n) as string
      UiTranslate.originals.delete(n)
    }
  }

  private static attrs(e: Element) {
    for (const a of ATTRS) {
      const v = e.getAttribute(a)
      if (v === null) { continue }
      const saved = UiTranslate.originalAttrs.get(e) || {}
      if (UiTranslate.isArabic()) {
        const ar = UiTranslate.translate(v)
        if (ar !== null && ar !== v) {
          saved[a] = v
          UiTranslate.originalAttrs.set(e, saved)
          e.setAttribute(a, ar)
        }
      } else if (saved[a] !== undefined) {
        e.setAttribute(a, saved[a])
        delete saved[a]
      }
    }
  }

  private static walk(root: Node) {
    if (root.nodeType == Node.TEXT_NODE) { UiTranslate.textNode(root); return }
    if (root.nodeType != Node.ELEMENT_NODE) { return }
    const el = root as Element
    if (SKIP_TAGS.has(el.tagName)) { return }
    UiTranslate.attrs(el)
    const w = document.createTreeWalker(el, NodeFilter.SHOW_TEXT | NodeFilter.SHOW_ELEMENT)
    let n = w.nextNode()
    while (n) {
      if (n.nodeType == Node.TEXT_NODE) { UiTranslate.textNode(n) } else { UiTranslate.attrs(n as Element) }
      n = w.nextNode()
    }
  }

  static start() {
    if (UiTranslate.started) { return }
    UiTranslate.started = true
    UiTranslate.lang = localStorage.getItem('Language') || ''
    const observer = new MutationObserver((records) => {
      const now = localStorage.getItem('Language') || ''
      if (now != UiTranslate.lang) {
        // the language was changed: the whole page again (it goes back to the original text, or is translated)
        UiTranslate.lang = now
        UiTranslate.walk(document.body)
        return
      }
      if (!UiTranslate.isArabic()) { return }
      for (const r of records) {
        if (r.type == 'childList') { r.addedNodes.forEach((n) => UiTranslate.walk(n)) }
        else if (r.type == 'characterData') { UiTranslate.textNode(r.target) }
        else if (r.type == 'attributes') { UiTranslate.attrs(r.target as Element) }
      }
    })
    observer.observe(document.body, { childList: true, subtree: true, characterData: true, attributes: true, attributeFilter: ATTRS })
    if (UiTranslate.isArabic()) { UiTranslate.walk(document.body) }
  }
}
