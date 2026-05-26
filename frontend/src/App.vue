<script setup>
import { ref, computed, onMounted } from 'vue'
import axios from 'axios'

const API_BASE = 'http://localhost:8000/api'

// States
const productos = ref([])
const ventas = ref([])
const loadingProductos = ref(true)
const loadingVentas = ref(true)
const submittingVenta = ref(false)

// Form
const form = ref({
  producto_id: '',
  cantidad: 1
})

// Notifications
const notification = ref({
  type: null,
  message: '',
  errors: null
})

// Helper to show notifications
const setNotification = (type, message, errors = null) => {
  notification.value = { type, message, errors }
  // Auto dismiss success notifications after 5 seconds
  if (type === 'success') {
    setTimeout(() => {
      if (notification.value.type === 'success') {
        clearNotification()
      }
    }, 5000)
  }
}

const clearNotification = () => {
  notification.value = { type: null, message: '', errors: null }
}

// Fetch Products
const fetchProductos = async () => {
  loadingProductos.value = true
  try {
    const response = await axios.get(`${API_BASE}/productos`)
    productos.value = response.data
    clearNotification()
  } catch (error) {
    console.error('Error fetching products:', error)
    setNotification('danger', 'Error al conectar con la API de Laravel. Asegúrate de que el servidor de Laravel esté activo (php artisan serve) corriendo en http://localhost:8000.')
  } finally {
    loadingProductos.value = false
  }
}

// Fetch Sales
const fetchVentas = async () => {
  loadingVentas.value = true
  try {
    const response = await axios.get(`${API_BASE}/ventas`)
    ventas.value = response.data
  } catch (error) {
    console.error('Error fetching sales:', error)
  } finally {
    loadingVentas.value = false
  }
}

// Computed for form
const selectedProduct = computed(() => {
  if (!form.value.producto_id) return null
  return productos.value.find(p => p.id === parseInt(form.value.producto_id)) || null
})

const calculatedTotal = computed(() => {
  if (!selectedProduct.value) return 0
  return selectedProduct.value.precio * form.value.cantidad
})

// Stats computed
const totalRevenue = computed(() => {
  return ventas.value.reduce((sum, v) => sum + parseFloat(v.total), 0)
})

const totalSalesCount = computed(() => {
  return ventas.value.length
})

// Form submit
const registrarVenta = async () => {
  if (!form.value.producto_id) {
    setNotification('danger', 'Por favor, selecciona un producto.')
    return
  }
  
  if (form.value.cantidad < 1) {
    setNotification('danger', 'La cantidad debe ser al menos 1.')
    return
  }

  // Pre-validate stock locally
  if (selectedProduct.value && selectedProduct.value.stock < form.value.cantidad) {
    setNotification('danger', `Stock insuficiente. Solo quedan ${selectedProduct.value.stock} unidades de ${selectedProduct.value.nombre}.`)
    return
  }

  submittingVenta.value = true
  clearNotification()

  try {
    const response = await axios.post(`${API_BASE}/ventas`, {
      producto_id: form.value.producto_id,
      cantidad: form.value.cantidad
    })

    if (response.data.success) {
      // 1. Show success message
      setNotification('success', response.data.message)
      
      // 2. Reactively update product stock in screen immediately using returned product data
      const updatedProduct = response.data.producto
      const index = productos.value.findIndex(p => p.id === updatedProduct.id)
      if (index !== -1) {
        productos.value[index] = updatedProduct
      }

      // 3. Add the newly created sale to the list (so it displays at the top)
      ventas.value.unshift(response.data.venta)

      // 4. Reset form
      form.value.producto_id = ''
      form.value.cantidad = 1
    }
  } catch (error) {
    console.error('Error recording sale:', error)
    if (error.response && error.response.status === 422) {
      const apiErrors = error.response.data.errors
      let errorMsg = error.response.data.message || 'Error de validación.'
      setNotification('danger', errorMsg, apiErrors)
    } else {
      setNotification('danger', 'Error al procesar la venta en el servidor.')
    }
  } finally {
    submittingVenta.value = false
  }
}

// Helpers
const getStockClass = (stock) => {
  if (stock >= 10) return 'stock-high'
  if (stock >= 3) return 'stock-medium'
  return 'stock-low'
}

const getStockLabel = (stock) => {
  if (stock === 0) return 'Sin Stock'
  if (stock <= 2) return `¡Bajo! (${stock})`
  return `${stock} disp.`
}

const formatPrice = (price) => {
  return parseFloat(price).toFixed(2)
}

const formatDate = (dateString) => {
  if (!dateString) return ''
  const date = new Date(dateString)
  return date.toLocaleString('es-ES', {
    day: '2-digit',
    month: '2-digit',
    year: 'numeric',
    hour: '2-digit',
    minute: '2-digit',
    second: '2-digit'
  })
}

onMounted(() => {
  fetchProductos()
  fetchVentas()
})
</script>

<template>
  <div class="app-container">
    
    <!-- HEADER -->
    <header class="app-header">
      <div class="header-title">
        <h1>SISTEMA DE VENTAS & STOCK</h1>
        <p>Laravel 11 API + Vue 3 Composition API • Dashboard de Operaciones</p>
      </div>
      <div class="header-stats">
        <div class="stat-box">
          <span class="stat-label">Ingresos Totales</span>
          <span class="stat-value text-success">${{ formatPrice(totalRevenue) }}</span>
        </div>
        <div class="stat-box">
          <span class="stat-label">Ventas Realizadas</span>
          <span class="stat-value">{{ totalSalesCount }}</span>
        </div>
      </div>
    </header>

    <!-- NOTIFICATION BAR -->
    <div v-if="notification.type" :class="['alert', `alert-${notification.type}`]">
      <span v-if="notification.type === 'success'">✓</span>
      <span v-else>✗</span>
      <div>
        <p>{{ notification.message }}</p>
        <ul v-if="notification.errors" class="error-list">
          <li v-for="(errs, field) in notification.errors" :key="field">
            <span v-for="err in errs" :key="err">{{ err }}</span>
          </li>
        </ul>
      </div>
      <button @click="clearNotification" style="margin-left: auto; background: none; border: none; color: inherit; cursor: pointer; font-weight: bold;">✕</button>
    </div>

    <!-- MAIN BODY GRID -->
    <div class="main-grid">
      
      <!-- LEFT SECTION: PRODUCTS LIST -->
      <section class="section-card">
        <div class="section-title">
          📦 Inventario de Productos
          <span class="badge" v-if="!loadingProductos">{{ productos.length }} Items</span>
        </div>

        <!-- Loading spinner -->
        <div v-if="loadingProductos" class="loading-container">
          <div class="spinner"></div>
          <p>Cargando catálogo de productos...</p>
        </div>

        <!-- Products view -->
        <div v-else-if="productos.length > 0" class="products-grid">
          <div v-for="prod in productos" :key="prod.id" class="product-card">
            <div class="product-header">
              <span class="product-name">{{ prod.nombre }}</span>
              <span class="product-id-badge">ID: {{ prod.id }}</span>
            </div>
            
            <div class="product-info">
              <div class="product-price">
                {{ formatPrice(prod.precio) }}
              </div>
              <div class="stock-indicator">
                <span class="stock-label">Stock</span>
                <span :class="['stock-value', getStockClass(prod.stock)]">
                  {{ getStockLabel(prod.stock) }}
                </span>
              </div>
            </div>
          </div>
        </div>

        <div v-else class="empty-state">
          <span class="empty-icon">⚠️</span>
          <h3>Sin Productos</h3>
          <p>No se encontraron productos en la base de datos. Ejecute los seeders de Laravel.</p>
        </div>
      </section>

      <!-- RIGHT SECTION: SELL FORM -->
      <section class="section-card">
        <div class="section-title">
          🛒 Registrar Nueva Venta
        </div>

        <form @submit.prevent="registrarVenta" style="display: flex; flex-direction: column; gap: 1.25rem;">
          
          <!-- Product selection -->
          <div class="form-group">
            <label class="form-label">Seleccionar Producto</label>
            <select v-model="form.producto_id" class="form-select" required>
              <option value="" disabled selected>-- Seleccione un producto --</option>
              <option 
                v-for="prod in productos" 
                :key="prod.id" 
                :value="prod.id" 
                :disabled="prod.stock === 0"
              >
                {{ prod.nombre }} (Precio: ${{ formatPrice(prod.precio) }} - Stock: {{ prod.stock }})
              </option>
            </select>
          </div>

          <!-- Quantity field -->
          <div class="form-group">
            <label class="form-label">Cantidad a Vender</label>
            <input 
              v-model.number="form.cantidad" 
              type="number" 
              min="1" 
              class="form-input" 
              placeholder="Ingrese cantidad" 
              required
            />
          </div>

          <!-- Interactive Sale Receipt -->
          <div v-if="selectedProduct" class="receipt-summary">
            <div class="receipt-row">
              <span>Producto:</span>
              <span style="font-weight: 600; color: var(--text-primary);">{{ selectedProduct.nombre }}</span>
            </div>
            <div class="receipt-row">
              <span>Precio Unitario:</span>
              <span>${{ formatPrice(selectedProduct.precio) }}</span>
            </div>
            <div class="receipt-row">
              <span>Cantidad:</span>
              <span>{{ form.cantidad }} u.</span>
            </div>
            <div class="receipt-row total">
              <span>Total Estimado:</span>
              <span class="total-value">${{ formatPrice(calculatedTotal) }}</span>
            </div>
          </div>

          <!-- Submit Button -->
          <button 
            type="submit" 
            class="btn" 
            :disabled="submittingVenta || !form.producto_id || form.cantidad < 1"
          >
            <div v-if="submittingVenta" class="spinner" style="width: 16px; height: 16px; border-width: 2px;"></div>
            <span>{{ submittingVenta ? 'Procesando Venta...' : 'Completar Venta' }}</span>
          </button>
        </form>
      </section>

    </div>

    <!-- SALES HISTORY SECTION -->
    <section class="section-card sales-history-card">
      <div class="section-title">
        📋 Historial de Ventas Registradas
        <span class="badge" v-if="!loadingVentas">{{ ventas.length }} Ventas</span>
      </div>

      <!-- Loading spinner -->
      <div v-if="loadingVentas" class="loading-container">
        <div class="spinner"></div>
        <p>Cargando historial de ventas...</p>
      </div>

      <!-- Table View -->
      <div v-else-if="ventas.length > 0" class="table-responsive">
        <table class="sales-table">
          <thead>
            <tr>
              <th>ID Venta</th>
              <th>Producto</th>
              <th>Cantidad</th>
              <th>Precio Unitario</th>
              <th>Total de Venta</th>
              <th>Fecha y Hora</th>
            </tr>
          </thead>
          <tbody>
            <tr v-for="sale in ventas" :key="sale.id">
              <td>#{{ sale.id }}</td>
              <td style="font-weight: 600;">
                {{ sale.producto ? sale.producto.nombre : 'Producto Eliminado' }}
              </td>
              <td>{{ sale.cantidad }} unidades</td>
              <td>
                ${{ sale.producto ? formatPrice(sale.producto.precio) : '0.00' }}
              </td>
              <td class="sale-total-cell">
                ${{ formatPrice(sale.total) }}
              </td>
              <td class="date-cell">
                {{ formatDate(sale.created_at) }}
              </td>
            </tr>
          </tbody>
        </table>
      </div>

      <!-- Empty state -->
      <div v-else class="empty-state">
        <span class="empty-icon">💸</span>
        <h3>Sin Ventas Aún</h3>
        <p>No se han registrado ventas en el sistema. Utiliza el formulario de arriba para realizar tu primera transacción.</p>
      </div>
    </section>

  </div>
</template>
