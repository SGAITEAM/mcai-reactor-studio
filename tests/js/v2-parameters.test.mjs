import test from 'node:test';
import assert from 'node:assert/strict';
import { parameters, parametersForBounds, buildScenario, outsideObservedBounds } from '../../public/js/mcai-lab/parameters.js';

const bounds = {
  u235_enrichment_wt_percent: {lower:1.6, upper:3.1},
  fuel_temperature_K: {lower:556, upper:576},
  moderator_temperature_K: {lower:556, upper:576},
  coolant_pressure_MPa: {lower:15, upper:16},
  elemental_boron_ppm: {lower:0, upper:975},
  pin_pitch_cm: {lower:1.25, upper:1.27},
  pellet_radius_cm: {lower:.39, upper:.395},
  insertion_percent: {lower:0, upper:100},
};

test('v2 defaults are within observed development ranges and diameter converts to radius', () => {
  const config = parametersForBounds(bounds);
  const controls = new Map(config.map(p => [p.key, {
    value:String(p.initial), min:String(p.min ?? ''), max:String(p.max ?? ''), checkValidity:()=>true
  }]));
  const scenario = buildScenario(controls, {value:'0'});
  assert.deepEqual(outsideObservedBounds(scenario,bounds), []);
  assert.equal(scenario.pellet_radius_cm, .3925);
  assert.equal(config.find(p => p.key==='pellet_diameter_cm').min, .78);
  controls.get('coolant_pressure_MPa').value = '17';
  const outside = buildScenario(controls,{value:'0'});
  assert.deepEqual(outsideObservedBounds(outside,bounds), ['coolant_pressure_MPa']);
  assert.equal(outside.coolant_pressure_MPa,17);
});

test('v1 parameters remain unchanged', () => {
  assert.equal(parametersForBounds(), parameters);
  assert.equal(parameters.find(p=>p.key==='pellet_diameter_cm').min,.80);
});
