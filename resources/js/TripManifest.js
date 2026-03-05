export const getManifestTemplate = (trip) => {
    const amountToCollect = parseFloat(trip.total_revenue || 0).toLocaleString('en-US', {
        minimumFractionDigits: 2,
        maximumFractionDigits: 2
    });

    const dateStr = new Date().toLocaleDateString('ar-EG', {
        year: 'numeric',
        month: 'long',
        day: 'numeric'
    });

    return `
        <!DOCTYPE html>
        <html dir="rtl">
        <head>
            <meta charset="UTF-8">
            <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;600;700;900&display=swap" rel="stylesheet">
            <script src="https://cdn.tailwindcss.com"></script>
            <style>
                @page { size: A4; margin: 0; }
                body { font-family: 'Cairo', sans-serif; background: #fff; color: #1e293b; padding: 0; margin: 0; }
                .invoice-box { width: 210mm; min-height: 297mm; padding: 20mm; margin: auto; position: relative; border: 1px solid #eee; }
                .header-line { height: 8px; background: linear-gradient(90deg, #4f46e5 0%, #06b6d4 100%); border-radius: 4px; }
                .label { font-size: 10px; font-weight: 800; color: #94a3b8; text-transform: uppercase; }
                .value { font-size: 14px; font-weight: 700; color: #1e293b; }
            </style>
        </head>
        <body onload="window.print()">
            <div class="invoice-box">
                <div class="header-line mb-10"></div>
                
                <div class="flex justify-between items-start mb-12">
                    <div>
                        <h1 class="text-3xl font-black text-slate-900 mb-2">فاتورة شحن وتوصيل</h1>
                        <p class="text-xs font-bold text-indigo-500 tracking-widest uppercase">Shipping Invoice & Receipt</p>
                    </div>
                    <div class="text-left">
                        <div class="text-sm font-black text-slate-400 mb-1">تاريخ الإصدار: ${dateStr}</div>
                        <div class="text-2xl font-black text-slate-900 tracking-tighter">#INV-${trip.trip_number}</div>
                    </div>
                </div>

                <div class="grid grid-cols-2 gap-12 mb-12 pb-12 border-b border-slate-100">
                    <div>
                        <p class="label mb-3">مقدم الخدمة (الشركة):</p>
                        <h2 class="text-xl font-black text-slate-800 mb-1">شركة الأسطول الذكي للنقل</h2>
                        <p class="text-xs text-slate-500 font-bold leading-relaxed">
                            المنطقة الصناعية، المبنى الرئيسي<br>
                            هاتف: 970-123-456+ | البريد: support@fleet.ps
                        </p>
                    </div>
                    <div class="bg-slate-50 p-6 rounded-3xl border border-slate-100">
                        <p class="label mb-3">العميل المستلم:</p>
                        <h2 class="text-xl font-black text-slate-800 mb-1">${trip.client?.name || '---'}</h2>
                        <p class="text-xs text-slate-500 font-bold leading-relaxed">
                            وجهة التوصيل: ${trip.destination}<br>
                            تم الشحن من: ${trip.origin}
                        </p>
                    </div>
                </div>

                <table class="w-full mb-12 text-right border-collapse">
                    <thead>
                        <tr class="border-b-2 border-slate-900">
                            <th class="py-4 label text-right">وصف الخدمة</th>
                            <th class="py-4 label text-center">رقم الشاحنة</th>
                            <th class="py-4 label text-left">الإجمالي</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr class="border-b border-slate-100">
                            <td class="py-6">
                                <p class="font-black text-slate-800">خدمة نقل لوجستي</p>
                                <p class="text-[10px] text-slate-400 font-bold mt-1 uppercase">من ${trip.origin} إلى ${trip.destination}</p>
                            </td>
                            <td class="py-6 text-center font-bold text-slate-600">${trip.vehicle?.plate_number}</td>
                            <td class="py-6 text-left font-black text-slate-900">${amountToCollect} ₪</td>
                        </tr>
                    </tbody>
                </table>

                <div class="flex justify-between items-end mb-20">
                    <div class="max-w-md">
                        <h4 class="text-xs font-black text-slate-900 mb-2 tracking-widest uppercase">شروط الخدمة:</h4>
                        <p class="text-[9px] text-slate-400 font-bold leading-relaxed text-justify">
                            تعتبر هذه الفاتورة سند استلام رسمي للبضاعة المحملة. الشركة غير مسؤولة عن أي تلف ناتج عن سوء التغليف من قبل المرسل. يجب مراجعة الحمولة فور وصولها وقبل توقيع السائق.
                        </p>
                    </div>
                    <div class="w-64">
                        <div class="flex justify-between py-2 border-b border-slate-100">
                            <span class="text-xs font-bold text-slate-400">المجموع الفرعي:</span>
                            <span class="text-sm font-black text-slate-800">${amountToCollect} ₪</span>
                        </div>
                        <div class="flex justify-between py-2 border-b border-slate-100">
                            <span class="text-xs font-bold text-slate-400">الضريبة (0%):</span>
                            <span class="text-sm font-black text-slate-800">0.00 ₪</span>
                        </div>
                        <div class="flex justify-between py-4 bg-slate-900 rounded-xl px-4 mt-4 text-white">
                            <span class="text-xs font-bold opacity-70">الإجمالي الصافي:</span>
                            <span class="text-xl font-black">${amountToCollect} ₪</span>
                        </div>
                    </div>
                </div>

                <div class="grid grid-cols-2 gap-20 pt-10 mt-10">
                    <div class="text-center">
                        <div class="h-px bg-slate-200 mb-4"></div>
                        <p class="label uppercase">توقيع وختم الشركة</p>
                    </div>
                    <div class="text-center">
                        <div class="h-px bg-slate-200 mb-4"></div>
                        <p class="label uppercase">إقرار استلام العميل</p>
                    </div>
                </div>

                <div class="absolute bottom-10 left-20 right-20 flex justify-between items-center opacity-20">
                    <div class="text-[8px] font-black uppercase tracking-[5px]">ORIGINAL CUSTOMER COPY</div>
                    <div class="w-10 h-10 bg-slate-900 rounded-lg"></div>
                </div>
            </div>
        </body>
        </html>
    `;
};