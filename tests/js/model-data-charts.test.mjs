import test from 'node:test';
import assert from 'node:assert/strict';

test('v2 charts render on open and paired plots remain bound to the separate test', async () => {
    const values = [
        {reference_keff:.95,predicted_keff:.96,absolute_error:.01,field_relative_l2:.02,features:{test:1}},
        {reference_keff:1.02,predicted_keff:1.01,absolute_error:.01,field_relative_l2:.04,features:{test:2}},
    ];
    const records = {cv_oof:values,independent_test:values.map((r,i)=>({...r,old_absolute_error:.02+i*.01,old_field_relative_l2:.04+i*.01}))};
    const callbacks = {};
    const select = {value:'cv_oof',dataset:{splitLabels:JSON.stringify({cv_oof:'960 OOF · %15/%85',independent_test:'64 birincil test · %50/%50'})},addEventListener:(e,fn)=>callbacks[e]=fn};
    const feature = {value:'test', selectedOptions:[{textContent:'Test input'}],addEventListener(){}};
    const kinds = ['comparison','error','field','parameter','paired_keff','paired_field'];
    const text = Object.fromEntries(kinds.map(k=>[k,[]]));
    const canvases = kinds.map(k=>({
        dataset:{modelChart:k}, clientWidth:480, style:{},
        getContext:()=>new Proxy({fillText:(s)=>text[k].push(String(s))},{get:(o,p)=>o[p]??(()=>{}),set:(o,p,v)=>{o[p]=v;return true}})
    }));
    const nodes = {
        'model-evaluation-data':{textContent:JSON.stringify(records)},'model-split':select,
        'model-feature':feature,'model-chart-status':{},'model-advanced':{open:true,addEventListener(){}},
        'model-export-csv':{addEventListener(){}}
    };
    const exports = kinds.map(k=>({dataset:{export:k},addEventListener(){}}));
    globalThis.window={devicePixelRatio:1,addEventListener(){}};
    globalThis.document={
        getElementById:id=>nodes[id],
        querySelector:s=>s.startsWith('[data-export=')?exports.find(e=>s.includes(e.dataset.export)):{textContent:'v0.2.0'},
        querySelectorAll:s=>s==='[data-model-chart]'?canvases:exports,
    };
    try {
        await import('../../public/js/mcai-model-data.js');
        assert.ok(text.comparison.some(t=>t.includes('%15/%85')));
        assert.ok(text.paired_keff.some(t=>t.includes('%50/%50')));
        assert.ok(text.paired_field.some(t=>t.includes('PCA12 + CatBoost')));
        assert.ok(text.field.some(t=>t.includes('PCA12 + CatBoost')));
        select.value='independent_test';callbacks.change();
        assert.ok(text.comparison.some(t=>t.includes('%50/%50')));
        assert.ok(text.paired_keff.filter(t=>t.includes('%50/%50')).length>=2);
    } finally { delete globalThis.window; delete globalThis.document; }
});
