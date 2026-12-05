/**
 * Official Industrial Cost Estimation Engine for Amiran Packaging & Box Factory
 * Extracted and calibrated directly from Amiran MIS & JasperReports Formulas
 */

function calculateBoxCost(params = {}) {
  const {
    // Basic Specs
    quantity = 10000,
    boxes_per_sheet = 2,
    print_waste = 4, // default 4% waste (e.g. 10400 for 10000)

    // 1. Cardboard (مقوا)
    has_cardboard = true,
    cardboard_type = 'ایندربرد',
    cardboard_length = 1000, // mm
    cardboard_width = 700,   // mm
    cardboard_grammage = 300,// g/m2
    cardboard_unit_price = 55000, // price per kg (Toman or Rial normalized)

    // 2. Corrugated Sheet / Single (سینگل فلوت / ورق کارتن)
    has_sheet = false,
    sheet_category = 'سینگل E فلوت',
    sheet_length = 900, // mm
    sheet_width = 700,  // mm
    sheet_price = 14500,// per m2
    sheet_producer = 'تست ایرانی',

    // 3. Print & Lithography (چاپ افست و لیتوگرافی)
    has_print = true,
    zinc_status = 'زینک جدید',
    custom_color = false,
    custom_color_kg = 2,
    custom_color_price = 25000,
    print_colors_count = 4,
    print_type = 'افست',
    print_format = 'دوورقی', // 'دوورقی', 'چهارونیم ورقی', 'سه‌ورقی'
    print_length = 500,
    print_width = 700,

    // 4. Varnish & Cellophane (ورنی و سلفون)
    has_varnish = false,
    has_cellophane = true,
    cellophane_type = 'سلفون حرارتی مات',

    // 5. UV (یووی موضعی / سیلندری / شنی)
    has_uv = false,
    uv_shablon_status = 'شابلون موجود',
    uv_type = 'موضعی',

    // 6. Foil (فویل / طلاکوب)
    has_foil = false,
    foil_type = 'طلاکوب',
    foil_length = 150, // mm
    foil_width = 100,  // mm

    // 7. Emboss (برجسته)
    has_emboss = false,
    emboss_cliche_status = 'کلیشه جدید',
    emboss_type = 'مقوایی',

    // 8. Die & Mould (قالب و تیغ دایکات / لترپرس)
    has_blade = true,
    blade_status = 'جدید',
    blade_type = 'لترپرس', // 'لترپرس', 'دایکات', 'دایکات بوبست'

    // 9. Window Patching (طلق و پنجره)
    has_window = false,
    window_length = 100, // mm
    window_width = 20,   // mm
    window_thickness = 170, // micron

    // 10. Glue & Seam (چسب و لبه‌چسبانی)
    has_glue = true,
    glue_type = 'مقوایی', // 'مقوایی', 'لمینتی'
    glue_length_mm = 100, // mm
    glue_price = 28, // price per cm/unit

    // 11. Packaging & Transport (تسمه‌کشی، پوشال‌گیری و باربری)
    has_strapping = true,
    has_waste_stripping = true,
    has_transport = true,

    // Margins & Overheads (سود و سربار)
    profit_margin = 20, // 20% commercial profit
    insurance_percent = 0,
    delay_risk_percent = 0,
    overhead_percent = 5
  } = params;

  const qty = Math.max(1, parseInt(quantity) || 10000);
  const ups = Math.max(1, parseInt(boxes_per_sheet) || 1);
  const wastePercent = parseFloat(print_waste) || 4;

  // 1. Impression & Sheets Calculation (محاسبه دورماشین و تعداد شیت)
  const netSheets = Math.ceil(qty / ups);
  const wasteSheets = Math.ceil(netSheets * (wastePercent / 100));
  const machineRuns = netSheets + wasteSheets; // دورماشین با باطله
  const totalProductionUnits = qty + Math.ceil(qty * (wastePercent / 100)); // تیراژ کل با باطله

  // Cardboard dimensions & weight
  const cLengthM = (parseFloat(cardboard_length) || 1000) / 1000;
  const cWidthM = (parseFloat(cardboard_width) || 700) / 1000;
  const sheetAreaM2 = Math.max(0.01, cLengthM * cWidthM);

  // Sheets of parent cardboard needed
  // If printing format is 2-up from parent (e.g. 500x700 from 1000x700), parent sheet gives 2 press sheets
  let parentSheetDivisor = 1;
  const pLength = parseFloat(print_length) || 500;
  const pWidth = parseFloat(print_width) || 700;
  if ((cLengthM * 1000) >= (pLength * 1.9) && (cWidthM * 1000) >= (pWidth * 0.95)) {
    parentSheetDivisor = 2;
  }
  const totalParentSheets = Math.ceil(machineRuns / parentSheetDivisor);

  const grammage = parseFloat(cardboard_grammage) || 300;
  const weightPerSheetKg = (cLengthM * cWidthM * grammage) / 1000;
  const totalWeightKg = Math.round((totalParentSheets * weightPerSheetKg) * 10) / 10;

  // -----------------------------------------------------------------
  // 1. هزینه مقوا (Cardboard Cost)
  // -----------------------------------------------------------------
  let cardboardCost = 0;
  if (has_cardboard) {
    const unitPrice = parseFloat(cardboard_unit_price) || 55000;
    if (unitPrice > 200000) {
      // Price per 1000 sheets
      cardboardCost = Math.round((totalParentSheets / 1000) * unitPrice);
    } else {
      // Price per kg
      cardboardCost = Math.round(totalWeightKg * unitPrice);
    }
  }

  // -----------------------------------------------------------------
  // 2. هزینه سینگل فلوت، ورق کارتن و لمینت (Corrugated Sheet & Lamination)
  // -----------------------------------------------------------------
  let fluteCost = 0;
  let laminationCost = 0;
  if (has_sheet) {
    const sLenM = (parseFloat(sheet_length) || (pLength || 900)) / 1000;
    const sWidM = (parseFloat(sheet_width) || (pWidth || 700)) / 1000;
    const fluteAreaM2 = machineRuns * (sLenM * sWidM);

    let pricePerM2 = 14500;
    if (sheet_category?.includes('سه لایه')) pricePerM2 = 24000;
    if (sheet_category?.includes('پنج لایه')) pricePerM2 = 42000;
    if (parseFloat(sheet_price) > 0) pricePerM2 = parseFloat(sheet_price);

    fluteCost = Math.round(fluteAreaM2 * pricePerM2);
    // Lamination service cost
    laminationCost = Math.round(machineRuns * (sLenM * sWidM * 6000));
  }

  // -----------------------------------------------------------------
  // 3. هزینه چاپ، لیتوگرافی و زینک (Offset Printing & Lithography)
  // -----------------------------------------------------------------
  let plateCost = 0;
  let printCost = 0;
  let customColorCost = 0;

  if (has_print) {
    const colors = parseInt(print_colors_count) || 4;
    
    // Plate cost
    if (zinc_status === 'زینک جدید') {
      let plateUnit = 250000; // Toman per plate
      if (print_format?.includes('چهارونیم')) plateUnit = 350000;
      if (print_format?.includes('دوورقی')) plateUnit = 200000;
      plateCost = colors * plateUnit;
    }

    // Custom Pantone formulation
    if (custom_color) {
      customColorCost = (parseFloat(custom_color_kg) || 2) * (parseFloat(custom_color_price) || 250000);
    }

    // Press run labor / machine cost
    const thousandRuns = Math.max(1, Math.ceil(machineRuns / 1000));
    let runRatePerThousand = 75000; // per color per 1000 runs
    if (print_format?.includes('چهارونیم')) runRatePerThousand = 110000;
    if (print_type?.includes('UV')) runRatePerThousand *= 1.4;

    printCost = thousandRuns * colors * runRatePerThousand;
  }

  // -----------------------------------------------------------------
  // 4. هزینه سلفون و ورنی (Cellophane & Varnish Coating)
  // -----------------------------------------------------------------
  let varnishCost = 0;
  let cellophaneCost = 0;
  let cellophaneLaborCost = 0;

  if (has_varnish) {
    varnishCost = Math.round(machineRuns * (pLength * pWidth / 1000000) * 1200);
  }

  if (has_cellophane) {
    const celloAreaM2 = machineRuns * ((pLength * pWidth) / 1000000);
    let ratePerM2 = 2600; // thermal matte
    const type = cellophane_type || '';
    if (type.includes('براق')) ratePerM2 = 2400;
    if (type.includes('مخملی')) ratePerM2 = 9500;
    if (type.includes('طرح‌دار') || type.includes('طرح دار')) ratePerM2 = 7500;
    if (type.includes('واتربیس')) ratePerM2 = 3200;

    cellophaneCost = Math.round(celloAreaM2 * ratePerM2);
    cellophaneLaborCost = Math.round(celloAreaM2 * 650);
  }

  // -----------------------------------------------------------------
  // 5. هزینه یووی (Spot UV / Cylinder / Sand)
  // -----------------------------------------------------------------
  let uvCost = 0;
  if (has_uv) {
    const shablonFee = uv_shablon_status === 'شابلون جدید' ? 350000 : 0;
    const uvRunRate = uv_type?.includes('شنی') ? 3200 : 2600;
    const uvPass = Math.round(machineRuns * ((pLength * pWidth) / 1000000) * uvRunRate);
    uvCost = shablonFee + uvPass;
  }

  // -----------------------------------------------------------------
  // 6. هزینه طلاکوب و فویل (Hot Foil Stamping)
  // -----------------------------------------------------------------
  let foilCost = 0;
  if (has_foil) {
    const fAreaCm2 = ((parseFloat(foil_length) || 150) * (parseFloat(foil_width) || 100)) / 100;
    const clicheFee = Math.round(fAreaCm2 * 2500) + 400000;
    const stampPass = Math.round(machineRuns * 450);
    foilCost = clicheFee + stampPass;
  }

  // -----------------------------------------------------------------
  // 7. هزینه برجسته‌کاری (Embossing)
  // -----------------------------------------------------------------
  let embossCost = 0;
  if (has_emboss) {
    const clicheFee = emboss_cliche_status === 'کلیشه جدید' ? 450000 : 0;
    const embossPass = Math.round(machineRuns * 400);
    embossCost = clicheFee + embossPass;
  }

  // -----------------------------------------------------------------
  // 8. هزینه قالب و تیغ دایکات / لترپرس (Die-Cutting & Mould)
  // -----------------------------------------------------------------
  let bladeCost = 0;
  if (has_blade) {
    const mouldFee = blade_status === 'جدید' ? 1200000 : 0;
    let dieRate = 350; // Letterpress
    if (blade_type?.includes('بوبست') || blade_type?.includes('دایکات')) dieRate = 480;
    const diePassCost = Math.round(machineRuns * dieRate);
    bladeCost = mouldFee + diePassCost;
  }

  // -----------------------------------------------------------------
  // 9. هزینه طلق و پنجره (Window Patching)
  // -----------------------------------------------------------------
  let windowCost = 0;
  if (has_window) {
    const wLen = parseFloat(window_length) || 100;
    const wWid = parseFloat(window_width) || 20;
    const perimeterMm = (wLen + wWid) * 2;
    const windowMaterial = (wLen * wWid / 1000000) * 15000; // PVC film
    const windowGlueLabor = 250 + (perimeterMm * 0.5);
    windowCost = Math.round(qty * (windowMaterial + windowGlueLabor));
  }

  // -----------------------------------------------------------------
  // 10. هزینه چسب و لبه‌چسبانی (Glue & Folding)
  // -----------------------------------------------------------------
  let glueCost = 0;
  if (has_glue) {
    const glueLength = parseFloat(glue_length_mm) || 100;
    const glueRate = parseFloat(glue_price) || (glue_type === 'لمینتی' ? 120 : 28);
    glueCost = Math.round(totalProductionUnits * (glueLength / 10) * glueRate);
  }

  // -----------------------------------------------------------------
  // 11. پوشال‌گیری، تسمه‌کشی و حمل و نقل (Packaging & Transport)
  // -----------------------------------------------------------------
  const strippingCost = has_waste_stripping ? Math.round(qty * 20) : 0;
  const strappingCost = has_strapping ? (has_sheet ? 400000 : 300000) : 0;
  const transportCost = has_transport ? 200000 : 0;

  // -----------------------------------------------------------------
  // تفکیک هزینه مواد مستقیم و دستمزدها (Material vs Labor Breakdown)
  // -----------------------------------------------------------------
  const materialCost = cardboardCost + fluteCost + plateCost + customColorCost +
                       cellophaneCost + (has_uv ? (uvCost * 0.4) : 0) +
                       (has_foil ? (foilCost * 0.5) : 0) +
                       (has_window ? (windowCost * 0.6) : 0) +
                       (glueCost * 0.4) + strappingCost;

  const laborCost = laminationCost + printCost + varnishCost + cellophaneLaborCost +
                    (has_uv ? (uvCost * 0.6) : 0) +
                    (has_foil ? (foilCost * 0.5) : 0) + embossCost + bladeCost +
                    (has_window ? (windowCost * 0.4) : 0) +
                    (glueCost * 0.6) + strippingCost + transportCost;

  const totalRawCost = Math.round(materialCost + laborCost);
  const unitRawCost = Math.round(totalRawCost / qty);

  // -----------------------------------------------------------------
  // سود، بیمه، دیرکرد و قیمت فروش نهایی (Proforma Summary)
  // -----------------------------------------------------------------
  const profitMarginPercent = parseFloat(profit_margin) || 20;
  const overheadPct = parseFloat(overhead_percent) || 0;
  const insurancePct = parseFloat(insurance_percent) || 0;
  const delayPct = parseFloat(delay_risk_percent) || 0;
  const totalMarkupPercent = profitMarginPercent + overheadPct + insurancePct + delayPct;

  const profitAmount = Math.round(totalRawCost * (profitMarginPercent / 100));
  const overheadAmount = Math.round(totalRawCost * ((overheadPct + insurancePct + delayPct) / 100));
  const finalPrice = totalRawCost + profitAmount + overheadAmount;
  const unitPrice = Math.round(finalPrice / qty);

  return {
    quantity: qty,
    productionStats: {
      netSheets,
      wasteSheets,
      machineRuns,
      totalProductionUnits,
      parentSheetDivisor,
      totalParentSheets,
      sheetAreaM2,
      weightPerSheetKg: Math.round(weightPerSheetKg * 1000) / 1000,
      totalWeightKg
    },
    costBreakdown: {
      cardboardCost,
      fluteCost,
      laminationCost,
      plateCost,
      customColorCost,
      printCost,
      varnishCost,
      cellophaneCost,
      cellophaneLaborCost,
      uvCost,
      foilCost,
      embossCost,
      bladeCost,
      windowCost,
      glueCost,
      strippingCost,
      strappingCost,
      transportCost
    },
    materialCost,
    laborCost,
    totalRawCost,
    unitRawCost,
    profitMarginPercent,
    profitAmount,
    overheadAmount,
    finalPrice,
    unitPrice
  };
}

module.exports = {
  calculateBoxCost
};
