// Seller Listing Pipeline v2, follow-up (a) -- field sets per property category, drawn from
// SELL_Full_Page_Stages_1_2_3_14June26.xlsx's "COMMON DATA FOR CATEGORIES" section. Keyed by
// the exact category label shown in Stage1.vue's category ticks, each value stored into
// properties.category_specific_data as { [categoryLabel]: { [fieldKey]: value } }.
//
// type: 'number' | 'text' | 'boolean' | 'select'
export const CATEGORY_FIELDS = {
  // ---- Residential ----
  'Apartment/Flat': [
    { key: 'bedroom_config', label: 'Bedroom config (e.g. 3BHK)', type: 'text' },
    { key: 'bathrooms', label: 'Bathrooms', type: 'number' },
    { key: 'balconies', label: 'Balconies', type: 'number' },
    { key: 'monthly_maintenance', label: 'Monthly maintenance (₹)', type: 'number' },
    { key: 'study_room', label: 'Study room', type: 'boolean' },
    { key: 'servant_room', label: 'Servant room', type: 'boolean' },
  ],
  'Studio Apartment': [
    { key: 'built_up_area_sqft', label: 'Built-up area (sq ft)', type: 'number' },
    { key: 'floor_no', label: 'Floor no.', type: 'number' },
    { key: 'total_floor_in_building', label: 'Total floors in building', type: 'number' },
  ],
  'Row House': [
    { key: 'plot_size_sqyard', label: 'Plot size (sq yd)', type: 'number' },
    { key: 'storeys', label: 'Storeys', type: 'number' },
    { key: 'total_bedrooms', label: 'Total bedrooms', type: 'number' },
  ],
  'Villa/Independent House': [
    { key: 'plot_size_sqyard', label: 'Plot size (sq yd)', type: 'number' },
    { key: 'storeys', label: 'Storeys', type: 'number' },
    { key: 'stilt', label: 'Stilt', type: 'boolean' },
    { key: 'total_bedrooms_nos', label: 'Total bedrooms (nos.)', type: 'number' },
    { key: 'total_bedrooms_floorwise', label: 'Total bedrooms (floor-wise)', type: 'text' },
    { key: 'total_built_up_area', label: 'Total built-up area (sq ft)', type: 'number' },
  ],
  'Standalone Building': [
    { key: 'basement', label: 'Basement', type: 'boolean' },
    { key: 'total_built_up_area', label: 'Total built-up area (sq ft)', type: 'number' },
  ],
  'Independent Floor/Builder Floor': [
    { key: 'bedroom_config', label: 'Bedroom config (e.g. 3BHK)', type: 'text' },
    { key: 'bathrooms', label: 'Bathrooms', type: 'number' },
    { key: 'balconies', label: 'Balconies', type: 'number' },
    { key: 'monthly_maintenance', label: 'Monthly maintenance (₹)', type: 'number' },
    { key: 'study_room', label: 'Study room', type: 'boolean' },
  ],
  'Service Apartment': [
    { key: 'bedroom_config', label: 'Bedroom config', type: 'text' },
    { key: 'bathrooms', label: 'Bathrooms', type: 'number' },
    { key: 'balconies', label: 'Balconies', type: 'number' },
    { key: 'monthly_maintenance', label: 'Monthly maintenance (₹)', type: 'number' },
  ],
  'Farm House': [
    { key: 'plot_size_sqyard', label: 'Plot size (sq yd)', type: 'number' },
    { key: 'length_yards', label: 'Length (yards)', type: 'number' },
    { key: 'width_yards', label: 'Width (yards)', type: 'number' },
    { key: 'land_use', label: 'Land use', type: 'select', options: ['Agricultural', 'Green belt', 'Residential', 'Industrial'] },
    { key: 'built_up_area_sqft', label: 'Built-up area (sq ft)', type: 'number' },
    { key: 'boundary_wall', label: 'Masonry/stone boundary wall', type: 'boolean' },
    { key: 'bedroom_config', label: 'Bedroom config', type: 'text' },
    { key: 'bathrooms', label: 'Bathrooms', type: 'number' },
  ],
  'Plot': [
    { key: 'plot_size_sqyard', label: 'Plot size (sq yd)', type: 'number' },
  ],
  'Co-Living Spaces': [
    { key: 'shared_rooms', label: 'Shared rooms (e.g. 3-room group)', type: 'number' },
    { key: 'managed_by', label: 'Managed by', type: 'select', options: ['Owners', 'Agencies', 'Self'] },
    { key: 'wifi', label: 'Wi-Fi', type: 'boolean' },
    { key: 'elec_backup', label: 'Electricity backup', type: 'boolean' },
    { key: 'amc', label: 'AMC', type: 'boolean' },
    { key: 'food', label: 'Food', type: 'boolean' },
    { key: 'ac', label: 'AC', type: 'boolean' },
    { key: 'cleaning', label: 'Cleaning', type: 'boolean' },
  ],

  // ---- Commercial ----
  'Shops/Showrooms Retail': [
    { key: 'carpet_area_sqft', label: 'Carpet area (sq ft)', type: 'number' },
    { key: 'built_up_area_sqft', label: 'Built-up area (sq ft)', type: 'number' },
    { key: 'floor_no', label: 'Floor no.', type: 'number' },
    { key: 'total_floor_in_building', label: 'Total floors in building', type: 'number' },
  ],
  'Virtual Shared Spaces (Office/IT/SEZ)': [
    { key: 'carpet_area_sqft', label: 'Carpet area (sq ft)', type: 'number' },
    { key: 'built_up_area_sqft', label: 'Built-up area (sq ft)', type: 'number' },
    { key: 'total_leasable_floor_area', label: 'Total leasable floor area (sq ft)', type: 'number' },
    { key: 'floor_no', label: 'Floor no.', type: 'number' },
    { key: 'total_floor_in_building', label: 'Total floors in building', type: 'number' },
  ],
  'Shared Space (Co-Work)': [
    { key: 'area_min_cabin_sqft', label: 'Area of minimum cabin (sq ft)', type: 'number' },
    { key: 'number_of_units', label: 'Number of units', type: 'number' },
    { key: 'md_ceo_cabin_count', label: 'MD/CEO cabins', type: 'number' },
    { key: 'senior_mgmt_seating_count', label: 'Senior management seatings', type: 'number' },
    { key: 'cabin_2visitor_count', label: 'Cabins with desk + 2 visitor seats', type: 'number' },
  ],
  'Commercial Land': [
    { key: 'plot_size_sqyard', label: 'Plot size (sq yd)', type: 'number' },
    { key: 'storeys', label: 'Storeys', type: 'number' },
    { key: 'stilt', label: 'Stilt', type: 'boolean' },
    { key: 'total_built_up_area', label: 'Total built-up area (sq ft)', type: 'number' },
    { key: 'basement', label: 'Basement', type: 'boolean' },
  ],
  'Other Retail': [
    { key: 'carpet_area_sqft', label: 'Carpet area (sq ft)', type: 'number' },
    { key: 'built_up_area_sqft', label: 'Built-up area (sq ft)', type: 'number' },
  ],
  'Restaurant/F&B Outlet': [
    { key: 'carpet_area_sqft', label: 'Carpet area (sq ft)', type: 'number' },
    { key: 'built_up_area_sqft', label: 'Built-up area (sq ft)', type: 'number' },
    { key: 'floor_no', label: 'Floor no.', type: 'number' },
    { key: 'total_floor_in_building', label: 'Total floors in building', type: 'number' },
  ],
  'Land with Building': [
    { key: 'plot_size_sqyard', label: 'Plot size (sq yd)', type: 'number' },
    { key: 'storeys', label: 'Storeys', type: 'number' },
    { key: 'stilt', label: 'Stilt', type: 'boolean' },
    { key: 'total_built_up_area', label: 'Total built-up area (sq ft)', type: 'number' },
    { key: 'basement', label: 'Basement', type: 'boolean' },
  ],
  'Office/Serviced Offices': [
    { key: 'carpet_area_sqft', label: 'Carpet area (sq ft)', type: 'number' },
    { key: 'built_up_area_sqft', label: 'Built-up area (sq ft)', type: 'number' },
    { key: 'total_leasable_floor_area', label: 'Total leasable floor area (sq ft)', type: 'number' },
    { key: 'floor_no', label: 'Floor no.', type: 'number' },
    { key: 'total_floor_in_building', label: 'Total floors in building', type: 'number' },
    { key: 'hot_offer', label: 'Hot offer', type: 'boolean' },
  ],
  'Other Lease Earning Use': [
    { key: 'details', label: 'Describe the use', type: 'text' },
  ],

  // ---- Industrial ----
  'Warehouse/Godown': [
    { key: 'plot_size_sqyard', label: 'Plot size (sq yd)', type: 'number' },
    { key: 'storeys', label: 'Storeys', type: 'number' },
    { key: 'stilt', label: 'Stilt', type: 'boolean' },
    { key: 'total_built_up_area', label: 'Total built-up area (sq ft)', type: 'number' },
    { key: 'basement', label: 'Basement', type: 'boolean' },
    { key: 'floor_no', label: 'Floor no.', type: 'number' },
    { key: 'total_floor_in_building', label: 'Total floors in building', type: 'number' },
  ],
  'Factory': [
    { key: 'plot_size_sqyard', label: 'Plot size (sq yd)', type: 'number' },
    { key: 'storeys', label: 'Storeys', type: 'number' },
    { key: 'stilt', label: 'Stilt', type: 'boolean' },
    { key: 'total_built_up_area', label: 'Total built-up area (sq ft)', type: 'number' },
    { key: 'basement', label: 'Basement', type: 'boolean' },
  ],
  'Work-Shop': [
    { key: 'plot_size_sqmeter', label: 'Plot size (sq meter)', type: 'number' },
    { key: 'carpet_area_sqft', label: 'Carpet area (sq ft)', type: 'number' },
    { key: 'built_up_area_sqft', label: 'Built-up area (sq ft)', type: 'number' },
    { key: 'floor_no', label: 'Floor no.', type: 'number' },
    { key: 'total_floor_in_building', label: 'Total floors in building', type: 'number' },
    { key: 'total_leasable_floor_area', label: 'Total leasable floor area (sq ft)', type: 'number' },
  ],
  'Signage Space': [
    { key: 'area_sqft', label: 'Area of advertisement space (sq ft)', type: 'number' },
    { key: 'location', label: 'Location', type: 'text' },
    { key: 'approved_by_authorities', label: 'Approved by authorities', type: 'boolean' },
  ],
  'Light Industrial': [
    { key: 'plot_size_sqmeter', label: 'Plot size (sq meter)', type: 'number' },
    { key: 'carpet_area_sqft', label: 'Carpet area (sq ft)', type: 'number' },
    { key: 'built_up_area_sqft', label: 'Built-up area (sq ft)', type: 'number' },
    { key: 'floor_no', label: 'Floor no.', type: 'number' },
    { key: 'total_no_of_floors', label: 'Total no. of floors', type: 'number' },
    { key: 'total_leasable_floor_area', label: 'Total leasable floor area (sq ft)', type: 'number' },
  ],
  'Industrial Building/Factory with Land': [
    { key: 'plot_size_sqyard', label: 'Plot size (sq yd)', type: 'number' },
    { key: 'storeys', label: 'Storeys', type: 'number' },
    { key: 'stilt', label: 'Stilt', type: 'boolean' },
    { key: 'total_built_up_area', label: 'Total built-up area (sq ft)', type: 'number' },
    { key: 'basement', label: 'Basement', type: 'boolean' },
  ],
  'Advertisement Space': [
    { key: 'area_sqft', label: 'Area of advertisement space (sq ft)', type: 'number' },
    { key: 'location', label: 'Location', type: 'text' },
    { key: 'approved_by_authorities', label: 'Approved by authorities', type: 'boolean' },
  ],

  // ---- Others ----
  'Guest House/Holiday Home': [
    { key: 'shared_rooms', label: 'Shared rooms', type: 'number' },
    { key: 'managed_by', label: 'Managed by', type: 'select', options: ['Owners', 'Agencies', 'Self'] },
    { key: 'wifi', label: 'Wi-Fi', type: 'boolean' },
    { key: 'elec_backup', label: 'Electricity backup', type: 'boolean' },
    { key: 'amc', label: 'AMC', type: 'boolean' },
    { key: 'food', label: 'Food', type: 'boolean' },
    { key: 'ac', label: 'AC', type: 'boolean' },
    { key: 'cleaning', label: 'Cleaning', type: 'boolean' },
  ],
  'Short Term Stay Lease': [
    { key: 'shared_rooms', label: 'Shared rooms', type: 'number' },
    { key: 'managed_by', label: 'Managed by', type: 'select', options: ['Owners', 'Agencies', 'Self'] },
    { key: 'wifi', label: 'Wi-Fi', type: 'boolean' },
    { key: 'elec_backup', label: 'Electricity backup', type: 'boolean' },
    { key: 'amc', label: 'AMC', type: 'boolean' },
    { key: 'food', label: 'Food', type: 'boolean' },
    { key: 'ac', label: 'AC', type: 'boolean' },
    { key: 'cleaning', label: 'Cleaning', type: 'boolean' },
  ],
}
