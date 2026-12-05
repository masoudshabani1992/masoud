import React, { useState, useEffect, useMemo, useRef } from 'react';
import { api } from '../api/client';
import { matchProduct, formatNumber, formatToman, showSuccessToast } from '../utils/helpers';
import { useAuth } from '../context/AuthContext';
import AmiranBrandLogo from './AmiranBrandLogo';
import {
  Save,
  Printer,
  FileText,
  Calculator,
  RefreshCw,
  CheckCircle2,
  AlertCircle,
  Plus,
  History,
  Boxes,
  ArrowRight,
  Layers,
  Sparkles,
  Scissors,
  Bookmark,
  Check,
  Building2,
  Phone,
  Calendar,
  Hash,
  ChevronLeft,
  Search,
  X,
  DollarSign,
  TrendingUp,
  Percent,
  Sliders,
  Send,
  Eye,
  FileSpreadsheet,
  Award,
  Truck,
  ShieldCheck,
  Clock,
  Download
} from 'lucide-react';

/**
 * Pure Synchronous Industrial Packaging Cost Engine
 * Matches exact MIS JasperReports formulations for Cardboard & Lamination
 */
export function calculatePackagingLiveCost(data) {
  const qty = Math.max(1, parseInt(data.quantity) || 10000);
  const ups = Math.max(1, parseInt(data.boxes_per_sheet) || 1);
  const wastePercent = parseFloat(data.print_waste) || 4;

  const netSheets = Math.ceil(qty / ups);
  const wasteSheets = Math.ceil(netSheets * (wastePercent / 100));
  const machineRuns = netSheets + wasteSheets;
  const totalProductionUnits = qty + Math.ceil(qty * (wastePercent / 100));

  const cLengthM = (parseFloat(data.cardboard_length) || 1000) / 1000;
  const cWidthM = (parseFloat(data.cardboard_width) || 700) / 1000;
  const sheetAreaM2 = Math.max(0.01, cLengthM * cWidthM);

  const pLength = parseFloat(data.print_length) || 500;
  const pWidth = parseFloat(data.print_width) || 700;

  let parentSheetDivisor = 1;
  if ((cLengthM * 1000) >= (pLength * 1.9) && (cWidthM * 1000) >= (pWidth * 0.95)) {
    parentSheetDivisor = 2;
  }
  const totalParentSheets = Math.ceil(machineRuns / parentSheetDivisor);

  const grammage = parseFloat(data.cardboard_grammage) || 300;
  const weightPerSheetKg = (cLengthM * cWidthM * grammage) / 1000;
  const totalWeightKg = Math.round((totalParentSheets * weightPerSheetKg) * 10) / 10;

  // 1. Cardboard Cost
  let cardboardCost = 0;
  if (data.has_cardboard) {
    const unitPrice = parseFloat(data.cardboard_unit_price) || 55000;
    if (unitPrice > 200000) {
      cardboardCost = Math.round((totalParentSheets / 1000) * unitPrice);
    } else {
      cardboardCost = Math.round(totalWeightKg * unitPrice);
    }
  }

  // 2. Corrugated Sheet / Flute & Lamination
  let fluteCost = 0;
  let laminationCost = 0;
  if (data.has_sheet) {
    const sLenM = (parseFloat(data.sheet_length) || pLength) / 1000;
    const sWidM = (parseFloat(data.sheet_width) || pWidth) / 1000;
    const fluteAreaM2 = machineRuns * (sLenM * sWidM);

    let pricePerM2 = 14500;
    if (data.sheet_category?.includes('سه لایه')) pricePerM2 = 24000;
    if (data.sheet_category?.includes('پنج لایه')) pricePerM2 = 42000;
    if (parseFloat(data.sheet_price) > 0) pricePerM2 = parseFloat(data.sheet_price);

    fluteCost = Math.round(fluteAreaM2 * pricePerM2);
    laminationCost = Math.round(machineRuns * (sLenM * sWidM * 6000));
  }

  // 3. Print & Plates
  let plateCost = 0;
  let printCost = 0;
  let customColorCost = 0;
  if (data.has_print) {
    const colors = parseInt(data.print_colors_count) || 4;
    if (data.zinc_status === 'زینک جدید') {
      let plateUnit = 250000;
      if (data.print_format?.includes('چهارونیم')) plateUnit = 350000;
      if (data.print_format?.includes('دوورقی')) plateUnit = 200000;
      plateCost = colors * plateUnit;
    }

    if (data.custom_color) {
      customColorCost = (parseFloat(data.custom_color_kg) || 2) * 250000;
    }

    const thousandRuns = Math.max(1, Math.ceil(machineRuns / 1000));
    let runRatePerThousand = 75000;
    if (data.print_format?.includes('چهارونیم')) runRatePerThousand = 110000;
    if (data.print_type?.includes('UV')) runRatePerThousand *= 1.4;

    printCost = thousandRuns * colors * runRatePerThousand;
  }

  // 4. Cellophane & Varnish
  let varnishCost = 0;
  let cellophaneCost = 0;
  let cellophaneLaborCost = 0;
  if (data.has_varnish) {
    varnishCost = Math.round(machineRuns * (pLength * pWidth / 1000000) * 1200);
  }

  if (data.has_cellophane) {
    const celloAreaM2 = machineRuns * ((pLength * pWidth) / 1000000);
    let ratePerM2 = 2600;
    const type = data.cellophane_type || '';
    if (type.includes('براق')) ratePerM2 = 2400;
    if (type.includes('مخملی')) ratePerM2 = 9500;
    if (type.includes('طرح‌دار') || type.includes('طرح دار')) ratePerM2 = 7500;
    if (type.includes('واتربیس')) ratePerM2 = 3200;

    cellophaneCost = Math.round(celloAreaM2 * ratePerM2);
    cellophaneLaborCost = Math.round(celloAreaM2 * 650);
  }

  // 5. UV
  let uvCost = 0;
  if (data.has_uv) {
    const shablonFee = data.uv_shablon_status === 'شابلون جدید' ? 350000 : 0;
    const uvRunRate = data.uv_type?.includes('شنی') ? 3200 : 2600;
    const uvPass = Math.round(machineRuns * ((pLength * pWidth) / 1000000) * uvRunRate);
    uvCost = shablonFee + uvPass;
  }

  // 6. Foil
  let foilCost = 0;
  if (data.has_foil) {
    const fAreaCm2 = ((parseFloat(data.foil_length) || 150) * (parseFloat(data.foil_width) || 100)) / 100;
    const clicheFee = Math.round(fAreaCm2 * 2500) + 400000;
    const stampPass = Math.round(machineRuns * 450);
    foilCost = clicheFee + stampPass;
  }

  // 7. Emboss
  let embossCost = 0;
  if (data.has_emboss) {
    const clicheFee = data.emboss_cliche_status === 'کلیشه جدید' ? 450000 : 0;
    const embossPass = Math.round(machineRuns * 400);
    embossCost = clicheFee + embossPass;
  }

  // 8. Die
  let bladeCost = 0;
  if (data.has_blade) {
    const mouldFee = data.blade_status === 'جدید' ? 1200000 : 0;
    let dieRate = 350;
    if (data.blade_type?.includes('بوبست') || data.blade_type?.includes('دایکات')) dieRate = 480;
    const diePassCost = Math.round(machineRuns * dieRate);
    bladeCost = mouldFee + diePassCost;
  }

  // 9. Window
  let windowCost = 0;
  if (data.has_window) {
    const wLen = parseFloat(data.window_length) || 100;
    const wWid = parseFloat(data.window_width) || 20;
    const perimeterMm = (wLen + wWid) * 2;
    const windowMaterial = (wLen * wWid / 1000000) * 15000;
    const windowGlueLabor = 250 + (perimeterMm * 0.5);
    windowCost = Math.round(qty * (windowMaterial + windowGlueLabor));
  }

  // 10. Glue
  let glueCost = 0;
  if (data.has_glue) {
    const glueLength = parseFloat(data.glue_length_mm) || 100;
    const glueRate = parseFloat(data.glue_price) || (data.glue_type === 'لمینتی' ? 120 : 28);
    glueCost = Math.round(totalProductionUnits * (glueLength / 10) * glueRate);
  }

  // 11. Packaging & Transport
  const strippingCost = data.has_waste_stripping !== false ? Math.round(qty * 20) : 0;
  const strappingCost = data.has_strapping !== false ? (data.has_sheet ? 400000 : 300000) : 0;
  const transportCost = data.has_transport !== false ? 200000 : 0;

  // Breakdown Material vs Labor
  const materialCost = cardboardCost + fluteCost + plateCost + customColorCost +
                       cellophaneCost + (data.has_uv ? (uvCost * 0.4) : 0) +
                       (data.has_foil ? (foilCost * 0.5) : 0) +
                       (data.has_window ? (windowCost * 0.6) : 0) +
                       (glueCost * 0.4) + strappingCost;

  const laborCost = laminationCost + printCost + varnishCost + cellophaneLaborCost +
                    (data.has_uv ? (uvCost * 0.6) : 0) +
                    (data.has_foil ? (foilCost * 0.5) : 0) + embossCost + bladeCost +
                    (data.has_window ? (windowCost * 0.4) : 0) +
                    (glueCost * 0.6) + strippingCost + transportCost;

  const totalRawCost = Math.round(materialCost + laborCost);
  const unitRawCost = Math.round(totalRawCost / qty);

  const profitMarginPercent = parseFloat(data.profit_margin) || 20;
  const profitAmount = Math.round(totalRawCost * (profitMarginPercent / 100));
  const finalPrice = totalRawCost + profitAmount;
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
    finalPrice,
    unitPrice
  };
}

export default function IndustrialOrderForm({ onOrderSaved, onCancel, initialData }) {
  const { role } = useAuth();

  const [formData, setFormData] = useState({
    title: initialData?.title || '',
    order_code: initialData?.order_code || String(Math.floor(1000 + Math.random() * 9000)),
    archive_code: initialData?.archive_code || String(Math.floor(1000 + Math.random() * 9000)),
    customer_code: initialData?.customer_code || String(Math.floor(1000 + Math.random() * 9000)),
    customer_name: initialData?.customer_name || '',
    customer_phone: initialData?.customer_phone || '',
    quantity: initialData?.quantity || 10000,
    order_date: initialData?.order_date || '1405/09/14',
    file_date: initialData?.file_date || '1405/09/14',
    is_first_print: initialData?.is_first_print ?? true,
    photography: initialData?.photography || 'طراحی توسط امیران',
    old_archive_code: initialData?.old_archive_code || '',

    // Cardboard (مقوا)
    has_cardboard: initialData?.has_cardboard ?? true,
    cardboard_type: initialData?.cardboard_type || 'ایندربرد',
    cardboard_length: initialData?.cardboard_length || 1000,
    cardboard_width: initialData?.cardboard_width || 700,
    cardboard_grammage: initialData?.cardboard_grammage || 300,
    cardboard_unit_price: initialData?.cardboard_unit_price || 55000,

    // Corrugated Sheet / Flute (سینگل فلوت و ورق)
    has_sheet: initialData?.has_sheet ?? false,
    sheet_category: initialData?.sheet_category || 'سینگل E فلوت',
    sheet_producer: initialData?.sheet_producer || 'تست ایرانی',
    sheet_length: initialData?.sheet_length || 900,
    sheet_width: initialData?.sheet_width || 700,
    sheet_price: initialData?.sheet_price || 14500,

    // Print (چاپ)
    has_print: initialData?.has_print ?? true,
    zinc_status: initialData?.zinc_status || 'زینک جدید',
    custom_color: initialData?.custom_color ?? false,
    custom_color_kg: initialData?.custom_color_kg || 2,
    print_colors_count: initialData?.print_colors_count || 5,
    print_type: initialData?.print_type || 'افست',
    print_format: initialData?.print_format || 'دوورقی',
    print_length: initialData?.print_length || 500,
    print_width: initialData?.print_width || 700,
    print_waste: initialData?.print_waste || 4,
    boxes_per_sheet: initialData?.boxes_per_sheet || 2,

    // Varnish (ورنی)
    has_varnish: initialData?.has_varnish ?? false,

    // Cellophane (سلفون)
    has_cellophane: initialData?.has_cellophane ?? true,
    cellophane_type: initialData?.cellophane_type || 'سلفون حرارتی مات',

    // UV (یووی)
    has_uv: initialData?.has_uv ?? false,
    uv_shablon_status: initialData?.uv_shablon_status || 'شابلون موجود',
    uv_type: initialData?.uv_type || 'موضعی شنی',

    // Foil (فویل / طلاکوب)
    has_foil: initialData?.has_foil ?? false,
    foil_type: initialData?.foil_type || 'طلاکوب',
    foil_length: initialData?.foil_length || 150,
    foil_width: initialData?.foil_width || 100,

    // Emboss (برجسته)
    has_emboss: initialData?.has_emboss ?? false,
    emboss_cliche_status: initialData?.emboss_cliche_status || 'کلیشه جدید',
    emboss_type: initialData?.emboss_type || 'مقوایی',

    // Die / Blade (تیغ)
    has_blade: initialData?.has_blade ?? true,
    blade_status: initialData?.blade_status || 'جدید',
    blade_type: initialData?.blade_type || 'لترپرس',

    // Window (طلق)
    has_window: initialData?.has_window ?? false,
    window_length: initialData?.window_length || 100,
    window_width: initialData?.window_width || 20,
    window_thickness: initialData?.window_thickness || 170,

    // Glue (چسب)
    has_glue: initialData?.has_glue ?? true,
    glue_type: initialData?.glue_type || 'مقوایی',
    glue_length_mm: initialData?.glue_length_mm || 100,
    glue_price: initialData?.glue_price || 28,

    // Packaging & Transport
    has_strapping: initialData?.has_strapping ?? true,
    has_waste_stripping: initialData?.has_waste_stripping ?? true,
    has_transport: initialData?.has_transport ?? true,

    // Design & General Notes
    design_file_status: initialData?.design_file_status || 'دریافت خط تیغ',
    general_notes: initialData?.general_notes || 'کنترل دقیق روی خط تا و تیغ، لبه‌چسبانی با چسب استاندارد',

    // Profit Margin
    profit_margin: initialData?.profit_margin || 20
  });

  const [loading, setLoading] = useState(false);
  const [successMsg, setSuccessMsg] = useState(null);
  const [errorMsg, setErrorMsg] = useState(null);

  // Archive Search / Product History Modal
  const [showArchivePicker, setShowArchivePicker] = useState(false);
  const [archiveSearchTerm, setArchiveSearchTerm] = useState('');
  const [pastProjects, setPastProjects] = useState([]);
  const [loadingProjects, setLoadingProjects] = useState(false);

  // Official Pre-Invoice Modal (مشاهده پیش‌فاکتور رسمی)
  const [showInvoiceModal, setShowInvoiceModal] = useState(false);

  // Live Instant Pricing Calculation
  const liveCost = useMemo(() => {
    return calculatePackagingLiveCost(formData);
  }, [formData]);

  useEffect(() => {
    if (initialData) {
      setFormData((prev) => ({
        ...prev,
        ...initialData
      }));
    }
  }, [initialData]);

  const openArchivePicker = async () => {
    setShowArchivePicker(true);
    setLoadingProjects(true);
    try {
      const res = await api.getProjects();
      setPastProjects(res.projects || []);
    } catch (err) {
      console.error(err);
    } finally {
      setLoadingProjects(false);
    }
  };

  const handleSelectPastProduct = (p) => {
    setFormData((prev) => ({
      ...prev,
      title: `${p.title} (سفارش مجدد)`,
      old_archive_code: p.archive_code || p.tracking_code,
      customer_name: p.customer_name || prev.customer_name,
      customer_phone: p.customer_phone || prev.customer_phone,
      customer_code: p.customer_code || prev.customer_code,
      quantity: p.quantity || prev.quantity,
      has_cardboard: p.has_cardboard ?? prev.has_cardboard,
      cardboard_type: p.cardboard_type || prev.cardboard_type,
      cardboard_length: p.cardboard_length || prev.cardboard_length,
      cardboard_width: p.cardboard_width || prev.cardboard_width,
      cardboard_grammage: p.cardboard_grammage || prev.cardboard_grammage,
      cardboard_unit_price: p.cardboard_unit_price || prev.cardboard_unit_price,
      has_print: p.has_print ?? prev.has_print,
      zinc_status: p.zinc_status || prev.zinc_status,
      custom_color: p.custom_color ?? prev.custom_color,
      print_colors_count: p.print_colors_count || prev.print_colors_count,
      print_type: p.print_type || prev.print_type,
      print_format: p.print_format || prev.print_format,
      print_length: p.print_length || prev.print_length,
      print_width: p.print_width || prev.print_width,
      print_waste: p.print_waste || prev.print_waste,
      boxes_per_sheet: p.boxes_per_sheet || prev.boxes_per_sheet,
      has_varnish: p.has_varnish ?? prev.has_varnish,
      has_cellophane: p.has_cellophane ?? prev.has_cellophane,
      cellophane_type: p.cellophane_type || prev.cellophane_type,
      has_uv: p.has_uv ?? prev.has_uv,
      uv_shablon_status: p.uv_shablon_status || prev.uv_shablon_status,
      uv_type: p.uv_type || prev.uv_type,
      has_foil: p.has_foil ?? prev.has_foil,
      foil_type: p.foil_type || prev.foil_type,
      foil_length: p.foil_length || prev.foil_length,
      foil_width: p.foil_width || prev.foil_width,
      has_emboss: p.has_emboss ?? prev.has_emboss,
      emboss_cliche_status: p.emboss_cliche_status || prev.emboss_cliche_status,
      emboss_type: p.emboss_type || prev.emboss_type,
      has_blade: p.has_blade ?? prev.has_blade,
      blade_status: p.blade_status || prev.blade_status,
      blade_type: p.blade_type || prev.blade_type,
      has_window: p.has_window ?? prev.has_window,
      window_length: p.window_length || prev.window_length,
      window_width: p.window_width || prev.window_width,
      window_thickness: p.window_thickness || prev.window_thickness,
      has_glue: p.has_glue ?? prev.has_glue,
      glue_type: p.glue_type || prev.glue_type,
      glue_price: p.glue_price || prev.glue_price,
      glue_length_mm: p.glue_length_mm || prev.glue_length_mm,
      has_sheet: p.has_sheet ?? prev.has_sheet,
      sheet_category: p.sheet_category || prev.sheet_category,
      sheet_producer: p.sheet_producer || prev.sheet_producer,
      sheet_length: p.sheet_length || prev.sheet_length,
      sheet_width: p.sheet_width || prev.sheet_width,
      sheet_price: p.sheet_price || prev.sheet_price
    }));
    setShowArchivePicker(false);
  };

  const updateField = (key, value) => {
    setFormData((prev) => ({ ...prev, [key]: value }));
  };

  const handleGenerateNewArchiveCode = () => {
    const newCode = String(Math.floor(1000 + Math.random() * 9000));
    updateField('archive_code', newCode);
  };

  // 1. Submit as Production Project (خط تولید ۱۰ مرحله‌ای)
  const handleSubmitProduction = async (e) => {
    if (e) e.preventDefault();
    setErrorMsg(null);
    setSuccessMsg(null);

    if (!formData.title || !formData.title.trim()) {
      setErrorMsg('لطفاً نام سفارش / جعبه را وارد فرمایید.');
      return;
    }
    if (!formData.customer_name || !formData.customer_name.trim()) {
      setErrorMsg('لطفاً نام کارفرما / مشتری را وارد فرمایید.');
      return;
    }

    setLoading(true);
    try {
      const payload = {
        ...formData,
        box_type: `${formData.cardboard_type} - ${formData.has_sheet ? formData.sheet_category : 'مقوایی تک‌لا'}`,
        box_structure: `${formData.blade_type} / ${formData.glue_type}`,
        total_raw_cost: liveCost.totalRawCost,
        unit_raw_cost: liveCost.unitRawCost,
        final_price: liveCost.finalPrice,
        unit_price: liveCost.unitPrice,
        profit_amount: liveCost.profitAmount,
        cost_breakdown_json: JSON.stringify(liveCost)
      };

      const res = await api.createProject(payload);
      showSuccessToast('سفارش با برآورد مالی کامل ثبت و به خط تولید ۱۰ مرحله‌ای ارسال شد.', 'ثبت سفارش کارخانه');
      setSuccessMsg(`سفارش «${formData.title}» با کد آرشیو ${res.archiveCode || formData.archive_code} ثبت و وارد مرحله تولید شد.`);
      setTimeout(() => {
        if (onOrderSaved) onOrderSaved(res);
      }, 1000);
    } catch (err) {
      setErrorMsg(err.message || 'خطا در برقراری ارتباط با سرور');
    } finally {
      setLoading(false);
    }
  };

  // 2. Submit as Commercial Lead / Quotation (استعلام بازرگانی و پیش‌فاکتور)
  const handleSubmitAsLead = async () => {
    setErrorMsg(null);
    setSuccessMsg(null);

    if (!formData.title || !formData.title.trim()) {
      setErrorMsg('لطفاً نام سفارش / جعبه را وارد فرمایید.');
      return;
    }
    if (!formData.customer_name || !formData.customer_name.trim()) {
      setErrorMsg('لطفاً نام مشتری را وارد فرمایید.');
      return;
    }

    setLoading(true);
    try {
      const payload = {
        title: formData.title,
        customer_name: formData.customer_name,
        customer_phone: formData.customer_phone,
        quantity: formData.quantity,
        main_category: formData.has_sheet ? 'لمینتی' : 'مقوایی',
        cardboard_type: formData.cardboard_type,
        grammage: formData.cardboard_grammage,
        print_type: formData.print_type,
        print_colors_count: formData.print_colors_count,
        cellophane_type: formData.has_cellophane ? formData.cellophane_type : 'بدون سلفون',
        has_uv: formData.has_uv,
        has_foil: formData.has_foil,
        has_emboss: formData.has_emboss,
        estimated_unit_price: liveCost.unitPrice,
        estimated_total_price: liveCost.finalPrice,
        status: 'estimated',
        notes: `برآورد مواد: ${formatToman(liveCost.materialCost)} | دستمزد: ${formatToman(liveCost.laborCost)} | سود: ${liveCost.profitMarginPercent}٪`
      };

      await api.createMarketingLead(payload);
      showSuccessToast('استعلام با برآورد قیمت در کارتابل بازرگانی ذخیره گردید.', 'ثبت پیش‌فاکتور');
      setSuccessMsg(`استعلام «${formData.title}» با قیمت فی ${formatToman(liveCost.unitPrice)} در کارتابل بازرگانی ثبت شد.`);
    } catch (err) {
      setErrorMsg(err.message || 'خطا در ثبت استعلام');
    } finally {
      setLoading(false);
    }
  };

  const filteredPastProjects = pastProjects.filter((p) => {
    if (!archiveSearchTerm) return true;
    const term = archiveSearchTerm.toLowerCase();
    return (
      (p.title && p.title.toLowerCase().includes(term)) ||
      (p.customer_name && p.customer_name.toLowerCase().includes(term)) ||
      (p.archive_code && p.archive_code.includes(term)) ||
      (p.tracking_code && p.tracking_code.includes(term))
    );
  });

  return (
    <div className="w-full space-y-6">
      
      {/* Page Title & Breadcrumb Header */}
      <div className="bg-gradient-to-r from-slate-900 via-indigo-950 to-slate-900 text-white p-6 sm:p-8 rounded-3xl shadow-xl border border-slate-800 flex flex-wrap items-center justify-between gap-4">
        <div className="flex items-center gap-4">
          <div className="w-14 h-14 rounded-2xl bg-indigo-600/30 border border-indigo-400/40 flex items-center justify-center text-amber-300 shadow-inner">
            <Boxes className="w-8 h-8" />
          </div>
          <div>
            <div className="flex items-center gap-2.5">
              <h2 className="text-xl sm:text-2xl font-black text-white">
                سامانه یکپارچه سفارش جدید و برآورد صنعتی قیمت
              </h2>
              <span className="bg-emerald-500 text-white text-xs font-black px-3 py-1 rounded-full shadow-xs">
                فرمولاسیون دقیق MIS امیران
              </span>
            </div>
            <p className="text-sm text-slate-300 mt-1">
              محاسبه بهای تمام‌شده بر اساس فرمول‌های واقعی کارخانه (مقوا، سینگل، چاپ، سلفون، یووی، طلاکوب، تیغ و چسب)
            </p>
          </div>
        </div>

        {/* Action Controls */}
        <div className="flex items-center gap-3 flex-wrap">
          {successMsg && (
            <span className="text-emerald-300 bg-emerald-950/90 border border-emerald-500/50 px-4 py-2 rounded-xl text-xs sm:text-sm font-bold animate-pulse">
              ✓ {successMsg}
            </span>
          )}

          {errorMsg && (
            <span className="text-rose-200 bg-rose-950/90 border border-rose-500/50 px-4 py-2 rounded-xl text-xs sm:text-sm font-bold flex items-center gap-1.5 animate-shake">
              <AlertCircle className="w-4 h-4 text-rose-400" />
              <span>{errorMsg}</span>
            </span>
          )}

          {onCancel && (
            <button
              type="button"
              onClick={onCancel}
              className="px-4 py-2.5 bg-slate-800 hover:bg-slate-700 text-slate-300 rounded-xl text-xs sm:text-sm font-bold transition-all border border-slate-700 cursor-pointer"
            >
              انصراف و بازگشت
            </button>
          )}

          {/* Jasper Pre-Invoice Preview Button */}
          <button
            type="button"
            onClick={() => setShowInvoiceModal(true)}
            className="px-4 py-2.5 bg-indigo-600 hover:bg-indigo-500 text-white font-bold rounded-xl text-xs sm:text-sm shadow-md transition flex items-center gap-2 cursor-pointer"
          >
            <Printer className="w-4 h-4 text-indigo-200" />
            <span>مشاهده و چاپ پیش‌فاکتور</span>
          </button>

          <button
            type="button"
            onClick={handleSubmitAsLead}
            disabled={loading}
            className="px-4 py-2.5 bg-amber-500 hover:bg-amber-400 text-slate-950 font-black rounded-xl text-xs sm:text-sm shadow-md transition-all flex items-center gap-2 cursor-pointer active:scale-95"
          >
            <DollarSign className="w-4 h-4" />
            <span>ثبت استعلام بازرگانی</span>
          </button>

          <button
            type="button"
            onClick={handleSubmitProduction}
            disabled={loading}
            className="px-6 py-2.5 bg-emerald-600 hover:bg-emerald-500 text-white rounded-xl text-xs sm:text-sm font-black shadow-lg shadow-emerald-600/30 transition-all flex items-center gap-2 active:scale-95 cursor-pointer"
          >
            <Save className="w-4 h-4" />
            <span>{loading ? 'در حال ثبت...' : 'ثبت سفارش و ارسال به خط تولید'}</span>
          </button>
        </div>
      </div>

      {/* Main Content: 2-Column Responsive Layout (Main Form + Live Sticky Estimator) */}
      <div className="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
        
        {/* Left/Main Column: Industrial Specifications (8 Cols) */}
        <div className="lg:col-span-8 space-y-6">
          
          {/* Section 1: Base Order Information */}
          <div className="bg-white p-6 sm:p-7 rounded-3xl border border-slate-200 shadow-sm space-y-5">
            <div className="flex flex-wrap items-center justify-between border-b border-slate-100 pb-3.5 gap-3">
              <div className="flex items-center gap-2.5">
                <FileText className="w-5 h-5 text-indigo-600" />
                <h3 className="text-base font-black text-slate-800">۱. مشخصات پایه سفارش و کارفرما</h3>
              </div>
              
              {/* Search and Load from Archive Button */}
              <button
                type="button"
                onClick={openArchivePicker}
                className="flex items-center gap-1.5 px-3.5 py-1.5 text-xs font-bold text-amber-900 bg-amber-50 hover:bg-amber-100 border border-amber-300 rounded-xl transition-all shadow-xs cursor-pointer"
              >
                <Search className="w-4 h-4 text-amber-600" />
                <span>فراخوانی از سوابق و آرشیو کارخانه</span>
              </button>
            </div>

            {formData.old_archive_code && (
              <div className="bg-amber-50 border border-amber-200 p-3 rounded-xl flex items-center justify-between text-xs text-amber-900">
                <div className="flex items-center gap-2">
                  <Bookmark className="w-4 h-4 text-amber-600" />
                  <span>مشخصات فنی بر اساس کد آرشیو قبلی: <strong className="font-mono font-black">{formData.old_archive_code}</strong> بارگذاری شد.</span>
                </div>
                <button
                  type="button"
                  onClick={() => updateField('old_archive_code', '')}
                  className="text-amber-800 hover:text-rose-600"
                >
                  <X className="w-4 h-4" />
                </button>
              </div>
            )}

            <div className="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 gap-4 text-xs font-bold text-slate-700">
              
              <div>
                <label className="block mb-1 text-slate-900">نام سفارش / عنوان جعبه: *</label>
                <input
                  type="text"
                  value={formData.title}
                  onChange={(e) => updateField('title', e.target.value)}
                  placeholder="مثال: جعبه دارویی استامینوفن ۳۰ عددی"
                  className="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl focus:bg-white focus:border-indigo-500 focus:ring-1 focus:ring-indigo-500 text-xs font-bold transition"
                  required
                />
              </div>

              <div>
                <label className="block mb-1 text-slate-900">نام کارفرما / مشتری: *</label>
                <input
                  type="text"
                  value={formData.customer_name}
                  onChange={(e) => updateField('customer_name', e.target.value)}
                  placeholder="مثال: داروسازی البرز دارو"
                  className="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl focus:bg-white focus:border-indigo-500 focus:ring-1 focus:ring-indigo-500 text-xs font-bold transition"
                  required
                />
              </div>

              <div>
                <label className="block mb-1">شماره تماس مشتری:</label>
                <input
                  type="text"
                  value={formData.customer_phone}
                  onChange={(e) => updateField('customer_phone', e.target.value)}
                  placeholder="0912..."
                  className="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl focus:bg-white focus:border-indigo-500 focus:ring-1 focus:ring-indigo-500 text-xs font-mono transition text-left"
                  dir="ltr"
                />
              </div>

              <div>
                <label className="block mb-1 text-indigo-900">تیراژ سفارش (عدد): *</label>
                <input
                  type="number"
                  value={formData.quantity}
                  onChange={(e) => updateField('quantity', Math.max(1, parseInt(e.target.value) || 1))}
                  className="w-full px-3 py-2 bg-indigo-50/70 border border-indigo-200 rounded-xl focus:bg-white focus:border-indigo-500 text-xs font-mono font-black text-indigo-950 transition"
                />
              </div>

              <div>
                <label className="block mb-1">کد سفارش سیستم:</label>
                <input
                  type="text"
                  value={formData.order_code}
                  onChange={(e) => updateField('order_code', e.target.value)}
                  className="w-full px-3 py-2 bg-slate-100 border border-slate-200 rounded-xl text-xs font-mono font-bold text-slate-800"
                />
              </div>

              <div>
                <div className="flex items-center justify-between mb-1">
                  <label className="block">کد آرشیو نقشه و قالب:</label>
                  <button
                    type="button"
                    onClick={handleGenerateNewArchiveCode}
                    className="text-[10px] text-indigo-600 hover:underline flex items-center gap-0.5 cursor-pointer"
                  >
                    <RefreshCw className="w-2.5 h-2.5" />
                    کد جدید
                  </button>
                </div>
                <input
                  type="text"
                  value={formData.archive_code}
                  onChange={(e) => updateField('archive_code', e.target.value)}
                  className="w-full px-3 py-2 bg-slate-100 border border-slate-200 rounded-xl text-xs font-mono font-bold text-slate-800"
                />
              </div>

              <div>
                <label className="block mb-1">دسته‌بندی اصلی سفارش:</label>
                <select
                  value={formData.has_sheet ? 'laminated' : 'cardboard'}
                  onChange={(e) => updateField('has_sheet', e.target.value === 'laminated')}
                  className="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs font-bold"
                >
                  <option value="cardboard">جعبه مقوایی (تک‌لا / بهداشتی / دارویی)</option>
                  <option value="laminated">کارتن لمینتی (سینگل فلوت E/B/C + مقوا)</option>
                </select>
              </div>

              <div>
                <label className="block mb-1">وضعیت نوبت چاپ:</label>
                <select
                  value={formData.is_first_print ? 'first' : 'repeat'}
                  onChange={(e) => updateField('is_first_print', e.target.value === 'first')}
                  className="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs font-bold"
                >
                  <option value="first">چاپ اول (طراحی و قالب جدید)</option>
                  <option value="repeat">چاپ مجدد (سوابق و قالب موجود)</option>
                </select>
              </div>

              <div>
                <label className="block mb-1">طراحی و عکاسی صنعتی:</label>
                <select
                  value={formData.photography}
                  onChange={(e) => updateField('photography', e.target.value)}
                  className="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs font-bold"
                >
                  <option value="طراحی توسط امیران">طراحی توسط آتلیه امیران</option>
                  <option value="فایل آماده مشتری">فایل آماده و ارسالی مشتری</option>
                  <option value="اصلاح و ادیت فرم">اصلاح و انطباق فنی فایل</option>
                </select>
              </div>

            </div>
          </div>

          {/* Section 2: Cardboard Specifications */}
          <div className="bg-white p-6 sm:p-7 rounded-3xl border border-slate-200 shadow-sm space-y-4">
            <div className="flex items-center justify-between border-b border-slate-100 pb-3">
              <div className="flex items-center gap-2.5">
                <Layers className="w-5 h-5 text-indigo-600" />
                <h3 className="text-base font-black text-slate-800">۲. مشخصات مقوا (Cardboard)</h3>
              </div>
              <label className="flex items-center gap-2 text-xs font-bold text-slate-700 cursor-pointer">
                <input
                  type="checkbox"
                  checked={formData.has_cardboard}
                  onChange={(e) => updateField('has_cardboard', e.target.checked)}
                  className="rounded text-indigo-600 focus:ring-indigo-500 w-4 h-4"
                />
                <span>شامل مقوا می‌باشد</span>
              </label>
            </div>

            {formData.has_cardboard && (
              <div className="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 gap-4 text-xs font-bold text-slate-700">
                
                <div>
                  <label className="block mb-1">نوع مقوا:</label>
                  <select
                    value={formData.cardboard_type}
                    onChange={(e) => updateField('cardboard_type', e.target.value)}
                    className="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs font-bold"
                  >
                    <option value="ایندربرد">ایندربرد بهداشتی (FBB)</option>
                    <option value="پشت طوسی">پشت طوسی (Duplex / راشا)</option>
                    <option value="پشت سفید">پشت سفید (White Back)</option>
                    <option value="گلاسه">گلاسه (Art Paper)</option>
                    <option value="کرافت">کرافت طبیعی</option>
                    <option value="فابریانو">فابریانو و بافت‌دار</option>
                  </select>
                </div>

                <div>
                  <label className="block mb-1">گراماژ مقوا (گرم):</label>
                  <input
                    type="number"
                    value={formData.cardboard_grammage}
                    onChange={(e) => updateField('cardboard_grammage', Number(e.target.value))}
                    className="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs font-mono font-bold"
                    placeholder="300"
                  />
                </div>

                <div>
                  <label className="block mb-1">قیمت پایه مقوا (تومان/کیلو):</label>
                  <input
                    type="number"
                    value={formData.cardboard_unit_price}
                    onChange={(e) => updateField('cardboard_unit_price', Number(e.target.value))}
                    className="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs font-mono text-indigo-900 font-bold"
                  />
                </div>

                <div>
                  <label className="block mb-1">طول شیت مقوا (میلی‌متر):</label>
                  <input
                    type="number"
                    value={formData.cardboard_length}
                    onChange={(e) => updateField('cardboard_length', Number(e.target.value))}
                    className="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs font-mono"
                  />
                </div>

                <div>
                  <label className="block mb-1">عرض شیت مقوا (میلی‌متر):</label>
                  <input
                    type="number"
                    value={formData.cardboard_width}
                    onChange={(e) => updateField('cardboard_width', Number(e.target.value))}
                    className="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs font-mono"
                  />
                </div>

                <div className="bg-slate-50 p-2.5 rounded-xl border border-slate-100 flex flex-col justify-center">
                  <span className="text-[11px] text-slate-500 font-bold">وزن برآورد شده مقوا:</span>
                  <span className="text-xs font-black text-indigo-950 font-mono">
                    {liveCost.productionStats.totalWeightKg.toLocaleString('fa-IR')} کیلوگرم (شیت {liveCost.productionStats.weightPerSheetKg} kg)
                  </span>
                </div>

              </div>
            )}
          </div>

          {/* Section 3: Printing & Lithography Specifications */}
          <div className="bg-white p-6 sm:p-7 rounded-3xl border border-slate-200 shadow-sm space-y-4">
            <div className="flex items-center justify-between border-b border-slate-100 pb-3">
              <div className="flex items-center gap-2.5">
                <Printer className="w-5 h-5 text-indigo-600" />
                <h3 className="text-base font-black text-slate-800">۳. چاپ افست و لیتوگرافی (Printing & Plates)</h3>
              </div>
              <label className="flex items-center gap-2 text-xs font-bold text-slate-700 cursor-pointer">
                <input
                  type="checkbox"
                  checked={formData.has_print}
                  onChange={(e) => updateField('has_print', e.target.checked)}
                  className="rounded text-indigo-600 focus:ring-indigo-500 w-4 h-4"
                />
                <span>شامل چاپ می‌باشد</span>
              </label>
            </div>

            {formData.has_print && (
              <div className="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 gap-4 text-xs font-bold text-slate-700">
                
                <div>
                  <label className="block mb-1">نوع چاپ:</label>
                  <select
                    value={formData.print_type}
                    onChange={(e) => updateField('print_type', e.target.value)}
                    className="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs font-bold"
                  >
                    <option value="افست">افست استاندارد (Sheet-Fed Offset)</option>
                    <option value="افست UV">افست یووی متالایز</option>
                    <option value="دیجیتال">چاپ دیجیتال صنعتی</option>
                    <option value="فلکسو">فلکسوگرافی کارتن</option>
                  </select>
                </div>

                <div>
                  <label className="block mb-1">فرمت دستگاه چاپ (دورماشین):</label>
                  <select
                    value={formData.print_format}
                    onChange={(e) => updateField('print_format', e.target.value)}
                    className="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs font-bold"
                  >
                    <option value="دوورقی">دوورقی (۵۰۰x۷۰۰ mm)</option>
                    <option value="چهارونیم ورقی">چهارونیم ورقی (۹۰۰x۷۰۰ mm یا ۱۰۰۰x۷۰۰ mm)</option>
                    <option value="سه‌ورقی">سه‌ورقی (۶۰x۹۰ mm)</option>
                    <option value="یک‌ورقی">یک‌ورقی (۳۵x۵۰ mm)</option>
                  </select>
                </div>

                <div>
                  <label className="block mb-1">تعداد رنگ چاپ:</label>
                  <select
                    value={formData.print_colors_count}
                    onChange={(e) => updateField('print_colors_count', Number(e.target.value))}
                    className="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs font-mono font-bold"
                  >
                    <option value={1}>تک رنگ (1 Color)</option>
                    <option value={2}>دو رنگ (2 Colors)</option>
                    <option value={4}>چهار رنگ اصلی (CMYK)</option>
                    <option value={5}>پنج رنگ (+ ساختگی/پنتون)</option>
                    <option value={6}>شش رنگ تخصصی</option>
                  </select>
                </div>

                <div>
                  <label className="block mb-1">وضعیت زینک و پلیت:</label>
                  <select
                    value={formData.zinc_status}
                    onChange={(e) => updateField('zinc_status', e.target.value)}
                    className="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs font-bold"
                  >
                    <option value="زینک جدید">زینک جدید (نیازمند پلیت نو)</option>
                    <option value="زینک موجود">زینک موجود در آرشیو لیتوگرافی</option>
                  </select>
                </div>

                <div>
                  <label className="block mb-1">تعداد جعبه در هر شیت (Ups):</label>
                  <input
                    type="number"
                    value={formData.boxes_per_sheet}
                    onChange={(e) => updateField('boxes_per_sheet', Math.max(1, Number(e.target.value)))}
                    className="w-full px-3 py-2 bg-indigo-50/70 border border-indigo-200 rounded-xl text-xs font-mono font-black text-indigo-950"
                  />
                </div>

                <div>
                  <label className="block mb-1">درصد باطله و دورریز (%):</label>
                  <input
                    type="number"
                    value={formData.print_waste}
                    onChange={(e) => updateField('print_waste', Number(e.target.value))}
                    className="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs font-mono"
                  />
                </div>

                <div className="bg-slate-50 p-2.5 rounded-xl border border-slate-100 flex flex-col justify-center">
                  <span className="text-[11px] text-slate-500 font-bold">دورماشین چاپی با باطله:</span>
                  <span className="text-xs font-black text-indigo-950 font-mono">
                    {liveCost.productionStats.machineRuns.toLocaleString('fa-IR')} دور ({liveCost.productionStats.netSheets} خالص + {liveCost.productionStats.wasteSheets} باطله)
                  </span>
                </div>

              </div>
            )}
          </div>

          {/* Section 4: Finishing, Cellophane, UV & Foil */}
          <div className="bg-white p-6 sm:p-7 rounded-3xl border border-slate-200 shadow-sm space-y-4">
            <div className="flex items-center gap-2.5 border-b border-slate-100 pb-3">
              <Sparkles className="w-5 h-5 text-indigo-600" />
              <h3 className="text-base font-black text-slate-800">۴. خدمات تکمیلی، روکش، یووی و طلاکوب</h3>
            </div>

            <div className="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-4 gap-4 text-xs font-bold text-slate-700">
              
              {/* Cellophane */}
              <div className="p-3 bg-slate-50 border border-slate-200 rounded-2xl space-y-2">
                <label className="flex items-center gap-2 cursor-pointer">
                  <input
                    type="checkbox"
                    checked={formData.has_cellophane}
                    onChange={(e) => updateField('has_cellophane', e.target.checked)}
                    className="rounded text-indigo-600 focus:ring-indigo-500"
                  />
                  <span className="font-black text-slate-800">سلفون</span>
                </label>
                {formData.has_cellophane && (
                  <select
                    value={formData.cellophane_type}
                    onChange={(e) => updateField('cellophane_type', e.target.value)}
                    className="w-full px-2 py-1.5 bg-white border border-slate-200 rounded-lg text-[11px]"
                  >
                    <option value="سلفون حرارتی مات">حرارتی مات</option>
                    <option value="سلفون حرارتی براق">حرارتی براق</option>
                    <option value="واتربیس براق">واتربیس براق</option>
                    <option value="سلفون مخملی">مخملی (Soft Touch)</option>
                    <option value="طرح دار">طرح‌دار / هولوگرام</option>
                  </select>
                )}
              </div>

              {/* Spot UV */}
              <div className="p-3 bg-slate-50 border border-slate-200 rounded-2xl space-y-2">
                <label className="flex items-center gap-2 cursor-pointer">
                  <input
                    type="checkbox"
                    checked={formData.has_uv}
                    onChange={(e) => updateField('has_uv', e.target.checked)}
                    className="rounded text-indigo-600 focus:ring-indigo-500"
                  />
                  <span className="font-black text-slate-800">یووی (Spot UV / شنی)</span>
                </label>
                {formData.has_uv && (
                  <div className="space-y-1">
                    <select
                      value={formData.uv_type}
                      onChange={(e) => updateField('uv_type', e.target.value)}
                      className="w-full px-2 py-1.5 bg-white border border-slate-200 rounded-lg text-[11px]"
                    >
                      <option value="موضعی">موضعی استاندارد</option>
                      <option value="موضعی شنی">موضعی شنی (Sand UV)</option>
                      <option value="سیلندری">سیلندری سراسری</option>
                    </select>
                    <select
                      value={formData.uv_shablon_status}
                      onChange={(e) => updateField('uv_shablon_status', e.target.value)}
                      className="w-full px-2 py-1.5 bg-white border border-slate-200 rounded-lg text-[11px]"
                    >
                      <option value="شابلون موجود">شابلون موجود</option>
                      <option value="شابلون جدید">شابلون جدید</option>
                    </select>
                  </div>
                )}
              </div>

              {/* Foil Stamping */}
              <div className="p-3 bg-slate-50 border border-slate-200 rounded-2xl space-y-2">
                <label className="flex items-center gap-2 cursor-pointer">
                  <input
                    type="checkbox"
                    checked={formData.has_foil}
                    onChange={(e) => updateField('has_foil', e.target.checked)}
                    className="rounded text-indigo-600 focus:ring-indigo-500"
                  />
                  <span className="font-black text-slate-800">طلاکوب / فویل</span>
                </label>
                {formData.has_foil && (
                  <div className="space-y-1">
                    <select
                      value={formData.foil_type}
                      onChange={(e) => updateField('foil_type', e.target.value)}
                      className="w-full px-2 py-1.5 bg-white border border-slate-200 rounded-lg text-[11px]"
                    >
                      <option value="طلاکوب">طلاکوب طلایی</option>
                      <option value="نقره‌کوب">نقره‌کوب</option>
                      <option value="هولوگرام">فویل هولوگرام</option>
                      <option value="مسی / رزگلد">رزگلد / مسی</option>
                    </select>
                    <div className="grid grid-cols-2 gap-1">
                      <input
                        type="number"
                        placeholder="طول"
                        value={formData.foil_length}
                        onChange={(e) => updateField('foil_length', Number(e.target.value))}
                        className="w-full px-1.5 py-1 text-[11px] bg-white border border-slate-200 rounded text-center"
                      />
                      <input
                        type="number"
                        placeholder="عرض"
                        value={formData.foil_width}
                        onChange={(e) => updateField('foil_width', Number(e.target.value))}
                        className="w-full px-1.5 py-1 text-[11px] bg-white border border-slate-200 rounded text-center"
                      />
                    </div>
                  </div>
                )}
              </div>

              {/* Emboss */}
              <div className="p-3 bg-slate-50 border border-slate-200 rounded-2xl space-y-2">
                <label className="flex items-center gap-2 cursor-pointer">
                  <input
                    type="checkbox"
                    checked={formData.has_emboss}
                    onChange={(e) => updateField('has_emboss', e.target.checked)}
                    className="rounded text-indigo-600 focus:ring-indigo-500"
                  />
                  <span className="font-black text-slate-800">برجسته‌کاری (Emboss)</span>
                </label>
                {formData.has_emboss && (
                  <select
                    value={formData.emboss_cliche_status}
                    onChange={(e) => updateField('emboss_cliche_status', e.target.value)}
                    className="w-full px-2 py-1.5 bg-white border border-slate-200 rounded-lg text-[11px]"
                  >
                    <option value="کلیشه جدید">کلیشه جدید</option>
                    <option value="کلیشه موجود">کلیشه موجود</option>
                  </select>
                )}
              </div>

            </div>
          </div>

          {/* Section 5: Corrugated Sheet, Flute & Lamination */}
          <div className="bg-white p-6 sm:p-7 rounded-3xl border border-slate-200 shadow-sm space-y-4">
            <div className="flex items-center justify-between border-b border-slate-100 pb-3">
              <div className="flex items-center gap-2.5">
                <Boxes className="w-5 h-5 text-indigo-600" />
                <h3 className="text-base font-black text-slate-800">۵. سینگل فلوت، کارتن و لمینت (Corrugated Sheet)</h3>
              </div>
              <label className="flex items-center gap-2 text-xs font-bold text-slate-700 cursor-pointer">
                <input
                  type="checkbox"
                  checked={formData.has_sheet}
                  onChange={(e) => updateField('has_sheet', e.target.checked)}
                  className="rounded text-indigo-600 focus:ring-indigo-500 w-4 h-4"
                />
                <span>جعبه لمینتی یا کارتن ۳/۵ لایه</span>
              </label>
            </div>

            {formData.has_sheet && (
              <div className="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 gap-4 text-xs font-bold text-slate-700">
                <div>
                  <label className="block mb-1">دسته ورق و فلوت:</label>
                  <select
                    value={formData.sheet_category}
                    onChange={(e) => updateField('sheet_category', e.target.value)}
                    className="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs font-bold"
                  >
                    <option value="سینگل E فلوت">سینگل فلوت E (ریز)</option>
                    <option value="سینگل B فلوت">سینگل فلوت B (متوسط)</option>
                    <option value="سینگل C فلوت">سینگل فلوت C (درشت)</option>
                    <option value="ورق سه لایه">کارتن ۳ لایه (ای یا بی)</option>
                    <option value="ورق پنج لایه">کارتن ۵ لایه صادراتی</option>
                  </select>
                </div>

                <div>
                  <label className="block mb-1">تولیدکننده / برند سینگل:</label>
                  <input
                    type="text"
                    value={formData.sheet_producer}
                    onChange={(e) => updateField('sheet_producer', e.target.value)}
                    placeholder="مثال: تست ایرانی / طاهری"
                    className="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs font-bold"
                  />
                </div>

                <div>
                  <label className="block mb-1">قیمت هر متر مربع سینگل (تومان):</label>
                  <input
                    type="number"
                    value={formData.sheet_price}
                    onChange={(e) => updateField('sheet_price', Number(e.target.value))}
                    className="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs font-mono text-indigo-900"
                  />
                </div>
              </div>
            )}
          </div>

          {/* Section 6: Die, Gluing & Window */}
          <div className="bg-white p-6 sm:p-7 rounded-3xl border border-slate-200 shadow-sm space-y-4">
            <div className="flex items-center gap-2.5 border-b border-slate-100 pb-3">
              <Scissors className="w-5 h-5 text-indigo-600" />
              <h3 className="text-base font-black text-slate-800">۶. قالب، تیغ، لبه‌چسبانی و طلق پنجره</h3>
            </div>

            <div className="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 gap-4 text-xs font-bold text-slate-700">
              
              <div>
                <label className="block mb-1">نوع قالب و تیغ:</label>
                <select
                  value={formData.blade_type}
                  onChange={(e) => updateField('blade_type', e.target.value)}
                  className="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs font-bold"
                >
                  <option value="لترپرس">لترپرس فلت‌بد</option>
                  <option value="دایکات بوبست">دایکات بوبست (Bobst Autoplaten)</option>
                  <option value="دایکات فکی">دایکات فکی</option>
                  <option value="روتاری">دایکات روتاری کارتن</option>
                </select>
              </div>

              <div>
                <label className="block mb-1">وضعیت قالب:</label>
                <select
                  value={formData.blade_status}
                  onChange={(e) => updateField('blade_status', e.target.value)}
                  className="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs font-bold"
                >
                  <option value="جدید">قالب جدید (نیازمند ساخت)</option>
                  <option value="موجود">قالب موجود در آرشیو</option>
                </select>
              </div>

              <div>
                <label className="block mb-1">نوع لبه‌چسبانی:</label>
                <select
                  value={formData.glue_type}
                  onChange={(e) => updateField('glue_type', e.target.value)}
                  className="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs font-bold"
                >
                  <option value="مقوایی">چسب ماشینی جعبه مقوایی</option>
                  <option value="لمینتی">چسب لمینتی گرم / سرد</option>
                  <option value="ته قفلی">ته‌قفلی اتوماتیک (Crash Lock)</option>
                  <option value="دستی">چسب دستی تخصصی</option>
                </select>
              </div>

              <div>
                <label className="block mb-1">طول چسب‌خور (میلی‌متر):</label>
                <input
                  type="number"
                  value={formData.glue_length_mm}
                  onChange={(e) => updateField('glue_length_mm', Number(e.target.value))}
                  className="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs font-mono"
                />
              </div>

              <div className="col-span-1 sm:col-span-2 p-3 bg-slate-50 border border-slate-200 rounded-2xl flex items-center justify-between">
                <label className="flex items-center gap-2 cursor-pointer">
                  <input
                    type="checkbox"
                    checked={formData.has_window}
                    onChange={(e) => updateField('has_window', e.target.checked)}
                    className="rounded text-indigo-600 focus:ring-indigo-500"
                  />
                  <span className="font-black text-slate-800">پنجره طلق‌دار PVC (ضخامت ۱۷۰ میکرون)</span>
                </label>
                {formData.has_window && (
                  <div className="flex items-center gap-2">
                    <span className="text-[11px] text-slate-500">محیط چسب‌خور:</span>
                    <span className="font-mono font-black text-indigo-950 text-xs">
                      {((Number(formData.window_length) + Number(formData.window_width)) * 2)} mm
                    </span>
                  </div>
                )}
              </div>

            </div>
          </div>

          {/* Section 7: Notes & Instructions */}
          <div className="bg-white p-6 sm:p-7 rounded-3xl border border-slate-200 shadow-sm space-y-3">
            <h3 className="text-base font-black text-slate-800 flex items-center gap-2">
              <FileSpreadsheet className="w-5 h-5 text-indigo-600" />
              <span>۷. توضیحات فنی و دستورالعمل اجرایی سالن تولید</span>
            </h3>
            <textarea
              value={formData.general_notes}
              onChange={(e) => updateField('general_notes', e.target.value)}
              rows={3}
              placeholder="نکات حیاتی مربوط به خط تا، جهت خواب مقوا، نوع بسته‌بندی نهایی..."
              className="w-full p-3 bg-slate-50 border border-slate-200 rounded-2xl text-xs font-bold focus:bg-white focus:border-indigo-500 transition"
            />
          </div>

        </div>

        {/* Right/Side Column: Live Sticky Cost Estimator & Profit Calculator (4 Cols) */}
        <div className="lg:col-span-4 sticky top-20 space-y-5">
          
          <div className="bg-gradient-to-b from-slate-900 via-indigo-950 to-slate-900 text-white rounded-3xl p-6 shadow-2xl border border-indigo-500/30 space-y-5">
            
            <div className="flex items-center justify-between border-b border-white/10 pb-4">
              <div className="flex items-center gap-2.5">
                <div className="w-10 h-10 rounded-xl bg-amber-400/20 text-amber-300 flex items-center justify-center font-bold">
                  <Calculator className="w-5 h-5" />
                </div>
                <div>
                  <h3 className="text-base font-black text-white">برآورد زنده بهای تمام‌شده</h3>
                  <span className="text-[11px] text-indigo-200 font-bold">فرمولاسیون صنعتی امیران</span>
                </div>
              </div>
              <span className="text-[10px] font-black px-2 py-0.5 rounded-full bg-emerald-500/20 text-emerald-300 border border-emerald-500/40 animate-pulse">
                Live 60fps
              </span>
            </div>

            {/* Imposition Summary */}
            <div className="bg-white/5 border border-white/10 rounded-2xl p-3.5 space-y-2 text-xs">
              <div className="flex justify-between items-center text-slate-300">
                <span>تیراژ کل سفارش:</span>
                <span className="font-mono font-black text-amber-300">{liveCost.quantity.toLocaleString('fa-IR')} عدد</span>
              </div>
              <div className="flex justify-between items-center text-slate-300">
                <span>تعداد در شیت (Ups):</span>
                <span className="font-mono font-bold text-white">{formData.boxes_per_sheet} عدد</span>
              </div>
              <div className="flex justify-between items-center text-slate-300">
                <span>دورماشین با باطله:</span>
                <span className="font-mono font-bold text-white">{liveCost.productionStats.machineRuns.toLocaleString('fa-IR')} دور</span>
              </div>
              <div className="flex justify-between items-center text-slate-300">
                <span>شیت مقوای مصرفی:</span>
                <span className="font-mono font-bold text-white">{liveCost.productionStats.totalParentSheets.toLocaleString('fa-IR')} برگ</span>
              </div>
              <div className="flex justify-between items-center text-slate-300">
                <span>وزن کل مقوا:</span>
                <span className="font-mono font-bold text-cyan-300">{liveCost.productionStats.totalWeightKg.toLocaleString('fa-IR')} کیلوگرم</span>
              </div>
            </div>

            {/* Detailed Cost Breakdown */}
            <div className="space-y-2 text-xs border-b border-white/10 pb-4">
              <div className="text-[11px] font-black text-indigo-300 mb-1 flex items-center justify-between">
                <span>تفکیک هزینه‌های مستقیم ساخت:</span>
              </div>

              {liveCost.costBreakdown.cardboardCost > 0 && (
                <div className="flex justify-between text-slate-300">
                  <span>هزینه مقوا:</span>
                  <span className="font-mono">{formatToman(liveCost.costBreakdown.cardboardCost)}</span>
                </div>
              )}

              {liveCost.costBreakdown.fluteCost > 0 && (
                <div className="flex justify-between text-slate-300">
                  <span>سینگل و لمینت:</span>
                  <span className="font-mono">{formatToman(liveCost.costBreakdown.fluteCost + liveCost.costBreakdown.laminationCost)}</span>
                </div>
              )}

              {liveCost.costBreakdown.plateCost > 0 && (
                <div className="flex justify-between text-slate-300">
                  <span>زینک و لیتوگرافی:</span>
                  <span className="font-mono">{formatToman(liveCost.costBreakdown.plateCost)}</span>
                </div>
              )}

              {liveCost.costBreakdown.printCost > 0 && (
                <div className="flex justify-between text-slate-300">
                  <span>اجرت چاپ افست:</span>
                  <span className="font-mono">{formatToman(liveCost.costBreakdown.printCost)}</span>
                </div>
              )}

              {liveCost.costBreakdown.cellophaneCost > 0 && (
                <div className="flex justify-between text-slate-300">
                  <span>سلفون و دستمزد:</span>
                  <span className="font-mono">{formatToman(liveCost.costBreakdown.cellophaneCost + liveCost.costBreakdown.cellophaneLaborCost)}</span>
                </div>
              )}

              {liveCost.costBreakdown.uvCost > 0 && (
                <div className="flex justify-between text-slate-300">
                  <span>یووی موضعی و شنی:</span>
                  <span className="font-mono">{formatToman(liveCost.costBreakdown.uvCost)}</span>
                </div>
              )}

              {liveCost.costBreakdown.foilCost > 0 && (
                <div className="flex justify-between text-slate-300">
                  <span>طلاکوب و کلیشه:</span>
                  <span className="font-mono">{formatToman(liveCost.costBreakdown.foilCost)}</span>
                </div>
              )}

              {liveCost.costBreakdown.embossCost > 0 && (
                <div className="flex justify-between text-slate-300">
                  <span>برجسته‌کاری:</span>
                  <span className="font-mono">{formatToman(liveCost.costBreakdown.embossCost)}</span>
                </div>
              )}

              {liveCost.costBreakdown.bladeCost > 0 && (
                <div className="flex justify-between text-slate-300">
                  <span>قالب و تیغ دایکات/لترپرس:</span>
                  <span className="font-mono">{formatToman(liveCost.costBreakdown.bladeCost)}</span>
                </div>
              )}

              {liveCost.costBreakdown.glueCost > 0 && (
                <div className="flex justify-between text-slate-300">
                  <span>چسب و لبه‌چسبانی:</span>
                  <span className="font-mono">{formatToman(liveCost.costBreakdown.glueCost)}</span>
                </div>
              )}

              <div className="flex justify-between text-slate-300">
                <span>تسمه‌کشی و پوشال‌گیری:</span>
                <span className="font-mono">{formatToman(liveCost.costBreakdown.strappingCost + liveCost.costBreakdown.strippingCost + liveCost.costBreakdown.transportCost)}</span>
              </div>
            </div>

            {/* Material vs Labor Totals */}
            <div className="bg-white/5 p-3 rounded-2xl space-y-1.5 text-xs">
              <div className="flex justify-between text-slate-300">
                <span>مجموع هزینه مواد:</span>
                <span className="font-mono font-bold text-white">{formatToman(liveCost.materialCost)}</span>
              </div>
              <div className="flex justify-between text-slate-300">
                <span>مجموع هزینه دستمزد و اجرا:</span>
                <span className="font-mono font-bold text-white">{formatToman(liveCost.laborCost)}</span>
              </div>
              <div className="flex justify-between text-slate-200 border-t border-white/10 pt-1.5 font-bold">
                <span>بهای تمام‌شده کل ساخت:</span>
                <span className="font-mono font-black text-rose-300 text-sm">
                  {formatToman(liveCost.totalRawCost)}
                </span>
              </div>
            </div>

            {/* Profit Margin Slider & Control */}
            <div className="space-y-2 bg-indigo-900/40 p-3.5 rounded-2xl border border-indigo-400/20">
              <div className="flex items-center justify-between text-xs">
                <span className="font-bold text-indigo-200 flex items-center gap-1.5">
                  <Percent className="w-3.5 h-3.5 text-amber-400" />
                  <span>سود بازرگانی کارخانه:</span>
                </span>
                <span className="font-mono font-black text-amber-400 text-sm">
                  {formData.profit_margin}٪ ({formatToman(liveCost.profitAmount)})
                </span>
              </div>
              <input
                type="range"
                min="0"
                max="60"
                step="1"
                value={formData.profit_margin}
                onChange={(e) => updateField('profit_margin', Number(e.target.value))}
                className="w-full accent-amber-400 cursor-pointer h-2 bg-slate-700 rounded-lg"
              />
            </div>

            {/* Final Quote & Unit Price Display */}
            <div className="bg-gradient-to-r from-emerald-600 to-teal-600 p-4 rounded-2xl shadow-lg space-y-1.5 text-white">
              <div className="flex items-center justify-between text-xs opacity-90">
                <span>قیمت فروش هر عدد جعبه (فی):</span>
                <span className="font-mono font-black text-sm bg-black/20 px-2 py-0.5 rounded-lg">
                  {formatToman(liveCost.unitPrice)}
                </span>
              </div>
              <div className="flex items-center justify-between text-sm font-black border-t border-white/20 pt-2">
                <span>مبلغ کل پیش‌فاکتور / فروش:</span>
                <span className="font-mono text-base text-yellow-200">
                  {formatToman(liveCost.finalPrice)}
                </span>
              </div>
            </div>

            {/* Fast Action Buttons */}
            <div className="space-y-2 pt-2">
              <button
                type="button"
                onClick={handleSubmitProduction}
                disabled={loading}
                className="w-full py-3 bg-emerald-500 hover:bg-emerald-400 text-slate-950 font-black rounded-xl text-xs sm:text-sm shadow-lg transition flex items-center justify-center gap-2 cursor-pointer active:scale-98"
              >
                <Save className="w-4 h-4" />
                <span>ثبت سفارش و ارسال به خط تولید (۱۰ مرحله)</span>
              </button>

              <button
                type="button"
                onClick={handleSubmitAsLead}
                disabled={loading}
                className="w-full py-2.5 bg-white/10 hover:bg-white/20 text-white font-bold rounded-xl text-xs transition flex items-center justify-center gap-2 cursor-pointer"
              >
                <DollarSign className="w-4 h-4 text-amber-300" />
                <span>ثبت به عنوان استعلام و پیش‌فاکتور</span>
              </button>
            </div>

          </div>

        </div>

      </div>

      {/* Official Pre-Invoice Modal (مطابق قالب رسمی جاسپر و نرم‌افزار دسکتاپ) */}
      {showInvoiceModal && (
        <div className="fixed inset-0 bg-slate-900/70 backdrop-blur-sm z-50 flex items-center justify-center p-4">
          <div className="bg-white rounded-3xl max-w-4xl w-full p-6 sm:p-8 shadow-2xl border border-slate-200 space-y-6 max-h-[90vh] flex flex-col overflow-y-auto print:p-0 print:border-none print:shadow-none">
            
            {/* Header & Controls */}
            <div className="flex items-center justify-between border-b border-slate-200 pb-4 no-print">
              <div className="flex items-center gap-3">
                <AmiranBrandLogo size="md" variant="horizontal" />
                <span className="text-xs bg-indigo-50 text-indigo-900 border border-indigo-200 px-3 py-1 rounded-full font-bold">
                  پیش‌فاکتور رسمی صنایع چاپ و بسته‌بندی امیران
                </span>
              </div>
              <div className="flex items-center gap-2">
                <button
                  onClick={() => window.print()}
                  className="px-4 py-2 bg-indigo-600 hover:bg-indigo-700 text-white font-bold rounded-xl text-xs flex items-center gap-1.5 shadow-sm cursor-pointer"
                >
                  <Printer className="w-4 h-4" />
                  <span>چاپ پیش‌فاکتور</span>
                </button>
                <button
                  onClick={() => setShowInvoiceModal(false)}
                  className="p-2 rounded-xl text-slate-400 hover:bg-slate-100 cursor-pointer"
                >
                  <X className="w-5 h-5" />
                </button>
              </div>
            </div>

            {/* Printable Invoice Sheet */}
            <div className="border border-slate-300 rounded-2xl p-6 sm:p-8 space-y-6 bg-white text-slate-900 text-xs">
              
              {/* Top Meta Header */}
              <div className="flex justify-between items-center border-b-2 border-slate-800 pb-4">
                <div className="space-y-1">
                  <h1 className="text-lg font-black text-slate-900">پیش فاکتور تولید کارتن و جعبه</h1>
                  <p className="text-[11px] text-slate-500">شرکت صنایع چاپ و بسته‌بندی آرمان امیران</p>
                </div>
                <div className="text-left space-y-1 font-mono">
                  <div>شماره درخواست: <strong className="text-indigo-900">{formData.order_code}</strong></div>
                  <div>کد آرشیو: <strong>{formData.archive_code}</strong></div>
                  <div>تاریخ: <strong>{formData.order_date}</strong></div>
                </div>
              </div>

              {/* Customer & Technical Summary Bar */}
              <div className="grid grid-cols-2 sm:grid-cols-4 gap-3 bg-slate-50 p-3.5 rounded-xl border border-slate-200 font-bold">
                <div>عنوان کار: <span className="text-indigo-950 font-black">{formData.title || 'سفارش جعبه'}</span></div>
                <div>کارفرما: <span className="text-slate-900">{formData.customer_name}</span></div>
                <div>تیراژ: <span className="font-mono font-black">{formData.quantity.toLocaleString('fa-IR')} عدد</span></div>
                <div>نوع جعبه: <span className="text-indigo-900">{formData.has_sheet ? 'لمینتی' : 'مقوایی'}</span></div>
              </div>

              {/* Technical Specifications Summary */}
              <div className="grid grid-cols-1 sm:grid-cols-2 gap-4 text-[11px] border border-slate-200 p-4 rounded-xl">
                <div>
                  <strong>نوع مقوا:</strong> {formData.cardboard_type} {formData.cardboard_grammage} گرم ({formData.cardboard_length}x{formData.cardboard_width} mm)
                </div>
                {formData.has_sheet && (
                  <div>
                    <strong>نوع سینگل:</strong> {formData.sheet_category} ({formData.sheet_producer})
                  </div>
                )}
                <div>
                  <strong>چاپ:</strong> {formData.print_type} {formData.print_format} ({formData.print_colors_count} رنگ) - {formData.zinc_status}
                </div>
                <div>
                  <strong>سلفون و روکش:</strong> {formData.has_cellophane ? formData.cellophane_type : 'بدون سلفون'}
                </div>
                <div>
                  <strong>قالب و تیغ:</strong> {formData.blade_type} ({formData.blade_status})
                </div>
                <div>
                  <strong>لبه‌چسبانی:</strong> {formData.glue_type} (طول چسب: {formData.glue_length_mm} mm)
                </div>
              </div>

              {/* Financial Calculation Table */}
              <table className="w-full border-collapse border border-slate-300 text-[11px]">
                <thead>
                  <tr className="bg-slate-100 text-slate-800">
                    <th className="border border-slate-300 p-2 text-right">شرح ردیف و هزینه ساخت</th>
                    <th className="border border-slate-300 p-2 text-center">مشخصات / متراژ / تیراژ</th>
                    <th className="border border-slate-300 p-2 text-left">مبلغ (تومان)</th>
                  </tr>
                </thead>
                <tbody>
                  <tr>
                    <td className="border border-slate-300 p-2 font-bold">۱. هزینه مقوا و متریال اصلی</td>
                    <td className="border border-slate-300 p-2 text-center font-mono">{liveCost.productionStats.totalWeightKg} کیلوگرم ({liveCost.productionStats.totalParentSheets} شیت)</td>
                    <td className="border border-slate-300 p-2 text-left font-mono">{formatToman(liveCost.costBreakdown.cardboardCost)}</td>
                  </tr>
                  {formData.has_sheet && (
                    <tr>
                      <td className="border border-slate-300 p-2 font-bold">۲. ورق سینگل و اجرت لمینت</td>
                      <td className="border border-slate-300 p-2 text-center font-mono">{formData.sheet_category}</td>
                      <td className="border border-slate-300 p-2 text-left font-mono">{formatToman(liveCost.costBreakdown.fluteCost + liveCost.costBreakdown.laminationCost)}</td>
                    </tr>
                  )}
                  <tr>
                    <td className="border border-slate-300 p-2 font-bold">۳. زینک، لیتوگرافی و اجرت چاپ افست</td>
                    <td className="border border-slate-300 p-2 text-center font-mono">{formData.print_colors_count} رنگ ({liveCost.productionStats.machineRuns} دورماشین)</td>
                    <td className="border border-slate-300 p-2 text-left font-mono">{formatToman(liveCost.costBreakdown.plateCost + liveCost.costBreakdown.printCost)}</td>
                  </tr>
                  {formData.has_cellophane && (
                    <tr>
                      <td className="border border-slate-300 p-2 font-bold">۴. سلفون و پوشش حرارتی</td>
                      <td className="border border-slate-300 p-2 text-center font-mono">{formData.cellophane_type}</td>
                      <td className="border border-slate-300 p-2 text-left font-mono">{formatToman(liveCost.costBreakdown.cellophaneCost + liveCost.costBreakdown.cellophaneLaborCost)}</td>
                    </tr>
                  )}
                  {formData.has_uv && (
                    <tr>
                      <td className="border border-slate-300 p-2 font-bold">۵. یووی موضعی / شنی</td>
                      <td className="border border-slate-300 p-2 text-center font-mono">{formData.uv_type}</td>
                      <td className="border border-slate-300 p-2 text-left font-mono">{formatToman(liveCost.costBreakdown.uvCost)}</td>
                    </tr>
                  )}
                  {formData.has_foil && (
                    <tr>
                      <td className="border border-slate-300 p-2 font-bold">۶. طلاکوب و کلیشه</td>
                      <td className="border border-slate-300 p-2 text-center font-mono">{formData.foil_length}x{formData.foil_width} mm</td>
                      <td className="border border-slate-300 p-2 text-left font-mono">{formatToman(liveCost.costBreakdown.foilCost)}</td>
                    </tr>
                  )}
                  <tr>
                    <td className="border border-slate-300 p-2 font-bold">۷. قالب، تیغ و اجرت دایکات/لترپرس</td>
                    <td className="border border-slate-300 p-2 text-center font-mono">{formData.blade_type}</td>
                    <td className="border border-slate-300 p-2 text-left font-mono">{formatToman(liveCost.costBreakdown.bladeCost)}</td>
                  </tr>
                  <tr>
                    <td className="border border-slate-300 p-2 font-bold">۸. لبه‌چسبانی، تسمه‌کشی و پوشال‌گیری</td>
                    <td className="border border-slate-300 p-2 text-center font-mono">{formData.glue_type}</td>
                    <td className="border border-slate-300 p-2 text-left font-mono">{formatToman(liveCost.costBreakdown.glueCost + liveCost.costBreakdown.strappingCost + liveCost.costBreakdown.strippingCost)}</td>
                  </tr>
                </tbody>
                <tfoot>
                  <tr className="bg-slate-50 font-bold">
                    <td colSpan={2} className="border border-slate-300 p-2 text-right">مجموع بهای تمام‌شده مستقیم ساخت:</td>
                    <td className="border border-slate-300 p-2 text-left font-mono text-rose-700">{formatToman(liveCost.totalRawCost)}</td>
                  </tr>
                  <tr className="bg-emerald-50 font-black text-xs text-emerald-950">
                    <td colSpan={2} className="border border-slate-300 p-2.5 text-right">قیمت فروش هر عدد جعبه (فی):</td>
                    <td className="border border-slate-300 p-2.5 text-left font-mono text-sm">{formatToman(liveCost.unitPrice)}</td>
                  </tr>
                  <tr className="bg-indigo-50 font-black text-sm text-indigo-950">
                    <td colSpan={2} className="border border-slate-300 p-3 text-right">مبلغ کل پیش‌فاکتور (قابل پرداخت):</td>
                    <td className="border border-slate-300 p-3 text-left font-mono text-base">{formatToman(liveCost.finalPrice)}</td>
                  </tr>
                </tfoot>
              </table>

              {/* Signatures */}
              <div className="grid grid-cols-3 gap-6 pt-8 text-center text-xs font-bold text-slate-700">
                <div className="border-t border-slate-300 pt-2">کارشناس برآورد و بازرگانی</div>
                <div className="border-t border-slate-300 pt-2">مدیریت تولید کارخانه</div>
                <div className="border-t border-slate-300 pt-2">تاییدیه کارفرما / مشتری</div>
              </div>

            </div>

          </div>
        </div>
      )}

      {/* Archive Modal for Past Projects */}
      {showArchivePicker && (
        <div className="fixed inset-0 bg-slate-900/60 backdrop-blur-sm z-50 flex items-center justify-center p-4">
          <div className="bg-white rounded-3xl max-w-2xl w-full p-6 shadow-2xl border border-slate-200 space-y-4 max-h-[85vh] flex flex-col">
            <div className="flex items-center justify-between border-b border-slate-100 pb-3">
              <div className="flex items-center gap-2">
                <Bookmark className="w-5 h-5 text-indigo-600" />
                <h3 className="font-black text-slate-800 text-base">انتخاب سفارش گذشته از آرشیو کارخانه</h3>
              </div>
              <button
                onClick={() => setShowArchivePicker(false)}
                className="p-1 rounded-lg text-slate-400 hover:bg-slate-100 cursor-pointer"
              >
                <X className="w-5 h-5" />
              </button>
            </div>

            <div className="relative">
              <Search className="w-4 h-4 text-slate-400 absolute right-3 top-3" />
              <input
                type="text"
                value={archiveSearchTerm}
                onChange={(e) => setArchiveSearchTerm(e.target.value)}
                placeholder="جستجو بر اساس نام جعبه، نام مشتری، کد آرشیو..."
                className="w-full pr-9 pl-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs font-bold focus:bg-white transition"
              />
            </div>

            <div className="flex-1 overflow-y-auto space-y-2 pr-1">
              {loadingProjects ? (
                <div className="text-center py-8 text-xs text-slate-400">در حال بارگذاری آرشیو...</div>
              ) : filteredPastProjects.length === 0 ? (
                <div className="text-center py-8 text-xs text-slate-400">سفارشی در آرشیو یافت نشد.</div>
              ) : (
                filteredPastProjects.map((p) => (
                  <div
                    key={p.id}
                    onClick={() => handleSelectPastProduct(p)}
                    className="p-3.5 bg-slate-50 hover:bg-indigo-50 border border-slate-200 hover:border-indigo-300 rounded-2xl cursor-pointer transition flex items-center justify-between group"
                  >
                    <div>
                      <div className="font-black text-slate-800 text-xs group-hover:text-indigo-950 flex items-center gap-2">
                        <span>{p.title}</span>
                        <span className="font-mono text-[10px] text-slate-400 bg-white px-2 py-0.5 rounded border border-slate-200">
                          {p.archive_code || p.tracking_code}
                        </span>
                      </div>
                      <div className="text-[11px] text-slate-500 mt-1 flex items-center gap-3">
                        <span>مشتری: <strong>{p.customer_name}</strong></span>
                        <span>تیراژ: <strong className="font-mono">{p.quantity?.toLocaleString('fa-IR')}</strong></span>
                        <span>مقوا: <strong>{p.cardboard_type}</strong></span>
                      </div>
                    </div>
                    <button className="px-3 py-1.5 bg-indigo-600 text-white rounded-xl text-xs font-bold opacity-0 group-hover:opacity-100 transition cursor-pointer">
                      انتخاب و فراخوانی
                    </button>
                  </div>
                ))
              )}
            </div>
          </div>
        </div>
      )}

    </div>
  );
}
