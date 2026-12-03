export function dimensionar(consumo, irradiacao, desempenho, modulo) {
  if (![consumo, irradiacao, desempenho].every(n => Number.isFinite(n) && n > 0) || desempenho > 1 || irradiacao > 24 || (modulo != null && (!Number.isFinite(modulo) || modulo <= 0))) throw new Error('Revise os valores informados.')
  const minimo = consumo / (365.25 / 12 * irradiacao * desempenho)
  const quantidade = modulo == null ? null : Math.ceil(minimo * 1000 / modulo)
  const kwp = quantidade == null ? minimo : quantidade * modulo / 1000
  const anual = kwp * irradiacao * desempenho * 365.25
  return { quantidade, kwp, anual, mensal: anual / 12 }
}
