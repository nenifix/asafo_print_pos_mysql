export function calculateSaleTotals({ digital, large, retail, dtf, services, materials, products }) {
  const findMaterial = (category, id) => materials[category]?.find((item) => item.id === Number(id));
  const findProduct = (id) => products.find((item) => item.id === Number(id));

  const digitalTotal = digital.reduce((sum, line) => sum + [
    findMaterial('paper', line.paper_id),
    findMaterial('finish', line.finish_id),
    findMaterial('foil', line.foil_id),
    findMaterial('foil_extra', line.foil_extra_id),
  ].reduce((partSum, item) => partSum + Number(item?.price || 0), 0) * line.quantity, 0);

  const largeTotal = large.reduce((sum, line) => {
    const item = findMaterial('large_format', line.material_id);
    const area = line.unit === 'in' ? (line.width / 12) * (line.height / 12) : line.width * line.height;
    return sum + Number(item?.price || 0) * area * line.quantity + (item && line.eyelet ? line.quantity : 0);
  }, 0);

  const retailTotal = retail.reduce((sum, line) => sum + Number(findProduct(line.item_id)?.price || 0) * line.quantity, 0);
  const dtfTotal = dtf.reduce((sum, line) => sum + Number(findMaterial('dtf', line.item_id)?.price || 0) * line.quantity, 0);
  const serviceTotal = services.reduce((sum, line) => sum + Number(findMaterial('service', line.item_id)?.price || 0) * line.quantity, 0);

  return {
    digital: round(digitalTotal),
    large: round(largeTotal),
    retail: round(retailTotal),
    dtf: round(dtfTotal),
    services: round(serviceTotal),
    grand: round(digitalTotal + largeTotal + retailTotal + dtfTotal + serviceTotal),
  };
}

function round(value) {
  return Math.round((value + Number.EPSILON) * 100) / 100;
}
