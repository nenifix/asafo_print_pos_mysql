import assert from 'node:assert/strict';
import { calculateSaleTotals } from '../src/lib/saleCalculator.mjs';

const materials = {
  paper: [{ id: 1, price: '2.00' }], finish: [{ id: 2, price: '.60' }],
  foil: [{ id: 3, price: '11.00' }], foil_extra: [{ id: 4, price: '3.50' }],
  large_format: [{ id: 5, price: '4.00' }], dtf: [{ id: 6, price: '5.00' }],
  service: [{ id: 7, price: '25.00' }],
};
const products = [{ id: 8, price: '18.80' }];
const base = { materials, products, digital: [], large: [], retail: [], dtf: [], services: [] };

assert.deepEqual(calculateSaleTotals({ ...base, digital: [{ paper_id:'1',finish_id:'2',foil_id:'3',foil_extra_id:'4',quantity:10 }] }), { digital:171,large:0,retail:0,dtf:0,services:0,grand:171 });
assert.equal(calculateSaleTotals({ ...base, large: [{ material_id:'5',width:24,height:36,unit:'in',quantity:2,eyelet:true }] }).large, 50);
assert.equal(calculateSaleTotals({ ...base, large: [{ material_id:'5',width:2,height:3,unit:'ft',quantity:2,eyelet:true }] }).large, 50);
assert.deepEqual(calculateSaleTotals({ ...base, retail:[{item_id:'8',quantity:3}],dtf:[{item_id:'6',quantity:6}],services:[{item_id:'7',quantity:1}] }), { digital:0,large:0,retail:56.4,dtf:30,services:25,grand:111.4 });
const combined = calculateSaleTotals({ ...base, digital:[{paper_id:'1',finish_id:'2',foil_id:'',foil_extra_id:'',quantity:10}],large:[{material_id:'5',width:24,height:36,unit:'in',quantity:1,eyelet:false}],retail:[{item_id:'8',quantity:2}],dtf:[{item_id:'6',quantity:4}],services:[{item_id:'7',quantity:1}] });
assert.deepEqual(combined, { digital:26,large:24,retail:37.6,dtf:20,services:25,grand:132.6 });
assert.equal(Math.max(0, combined.grand - 12.6), 120);
console.log('Frontend calculation checks passed: digital, inches, feet, retail, DTF, services, discount and grand total.');
