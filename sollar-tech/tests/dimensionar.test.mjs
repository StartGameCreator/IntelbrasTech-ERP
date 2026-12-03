import test from 'node:test'
import assert from 'node:assert/strict'
import {dimensionar} from '../src/dimensionar.mjs'
test('estima potência pela demanda sem definir um módulo', () => {
 const r=dimensionar(500,5,.8,null)
 assert.equal(r.quantidade,null)
 assert.ok(Math.abs(r.kwp-4.1068)<.001)
 assert.ok(Math.abs(r.mensal-500)<.001)
})
test('dimensionamento arredonda módulos para cima e conserva energia anual', () => {
 const r=dimensionar(500,5,.8,550)
 assert.equal(r.quantidade,8)
 assert.equal(r.kwp,4.4)
 assert.ok(r.mensal>=500)
 assert.equal(r.anual/12,r.mensal)
})
test('rejeita entrada inválida e desempenho fora da faixa', () => {
 for(const n of [0,-1,NaN,Infinity])assert.throws(()=>dimensionar(n,5,.8,550))
 assert.throws(()=>dimensionar(500,5,1.1,550))
})
