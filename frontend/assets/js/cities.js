
const CITIES = [
    'Prishtinë', 'Prizren', 'Pejë', 'Gjakovë', 'Mitrovicë', 'Ferizaj', 'Gjilan', 'Vushtrri', 'Podujevë', 'Suharekë',
    'Rahovec', 'Lipjan', 'Drenas', 'Malishevë', 'Skenderaj', 'Kamenicë', 'Viti', 'Deçan', 'Istog', 'Klinë',
    'Obiliq', 'Fushë Kosovë', 'Shtime', 'Kaçanik', 'Dragash', 'Novobërdë', 'Junik', 'Mamushë', 'Hani i Elezit',
    'Graçanicë', 'Shtërpcë', 'Zubin Potok', 'Zveçan', 'Leposaviq', 'Kllokot', 'Partesh', 'Ranillug', 'Mitrovicë e Veriut',
];
function cityOptions(selected = '', placeholder = 'Zgjidhni qytetin') {
    return `<option value="">${placeholder}</option>` +
        CITIES.map((c) => `<option ${c === selected ? 'selected' : ''}>${c}</option>`).join('');
}
