import { create } from 'zustand';
import { persist, createJSONStorage } from 'zustand/middleware';
import { Product, CustomizationOption } from '../types';

export interface POSItem {
    product: Product;
    quantity: number;
    weight_gram?: number;
    notes?: string;
    customizations?: CustomizationOption[];
    selected_price_option?: { id: string, name: string, price: number, multiplier: number } | null;
}

interface POSState {
    items: POSItem[];
    customerName: string;
    manualDiscountType: 'percent' | 'fixed' | null;
    manualDiscountValue: number;
    discountReason: string;
    addItem: (
        product: Product, 
        quantity?: number, 
        notes?: string, 
        customizations?: CustomizationOption[],
        selected_price_option?: { id: string, name: string, price: number, multiplier: number } | null,
        weight_gram?: number
    ) => void;
    removeItem: (
        productId: number, 
        customizations?: CustomizationOption[],
        selected_price_option?: { id: string, name: string, price: number, multiplier: number } | null,
        weight_gram?: number
    ) => void;
    updateQuantity: (
        productId: number, 
        quantity: number, 
        customizations?: CustomizationOption[],
        selected_price_option?: { id: string, name: string, price: number, multiplier: number } | null,
        weight_gram?: number
    ) => void;
    clearCart: () => void;
    setCustomerName: (name: string) => void;
    getTotal: () => number;
    getItemCount: () => number;
    toggleUpgradeClaim: (
        productId: number, 
        customizationId: number, 
        claim: boolean, 
        customizations?: CustomizationOption[],
        selected_price_option?: { id: string, name: string, price: number, multiplier: number } | null,
        weight_gram?: number
    ) => void;
    setManualDiscount: (type: 'percent' | 'fixed' | null, value: number, reason: string) => void;
    clearManualDiscount: () => void;
}

export const usePOSStore = create<POSState>()(
    persist(
        (set, get) => ({
            items: [],
            customerName: '',
            manualDiscountType: null,
            manualDiscountValue: 0,
            discountReason: '',
            addItem: (product, quantity = 1, notes = '', customizations = [], selected_price_option = null, weight_gram) => {
                set((state) => {
                    const newCustIds = (customizations || []).map((c) => c.id).sort().join(',');
                    const optId = selected_price_option?.id || '';
                    const weightVal = weight_gram || (product.unit === 'gram' ? 100 * quantity : undefined);
                    
                    const existingItem = state.items.find((item) => {
                        if (item.product.id !== product.id) return false;
                        const itemCustIds = (item.customizations || []).map((c) => c.id).sort().join(',');
                        const itemOptId = item.selected_price_option?.id || '';
                        const itemWeight = item.weight_gram || undefined;
                        return itemCustIds === newCustIds && itemOptId === optId && itemWeight === weightVal;
                    });

                    if (existingItem) {
                        return {
                            items: state.items.map((item) => {
                                const itemCustIds = (item.customizations || []).map((c) => c.id).sort().join(',');
                                const itemOptId = item.selected_price_option?.id || '';
                                const itemWeight = item.weight_gram || undefined;
                                return item.product.id === product.id && itemCustIds === newCustIds && itemOptId === optId && itemWeight === weightVal
                                    ? { 
                                        ...item, 
                                        quantity: item.quantity + quantity,
                                        weight_gram: item.weight_gram && weight_gram ? item.weight_gram + weight_gram : item.weight_gram, 
                                        notes: notes || item.notes 
                                      }
                                    : item;
                            }),
                        };
                    }

                    return { items: [...state.items, { product, quantity, weight_gram: weightVal, notes, customizations, selected_price_option }] };
                });
            },
            removeItem: (productId, customizations = [], selected_price_option = null, weight_gram) => {
                const newCustIds = (customizations || []).map((c) => c.id).sort().join(',');
                const optId = selected_price_option?.id || '';
                set((state) => ({
                    items: state.items.filter((item) => {
                        if (item.product.id !== productId) return true;
                        const itemCustIds = (item.customizations || []).map((c) => c.id).sort().join(',');
                        const itemOptId = item.selected_price_option?.id || '';
                        const itemWeight = item.weight_gram || undefined;
                        return itemCustIds !== newCustIds || itemOptId !== optId || itemWeight !== weight_gram;
                    }),
                }));
            },
            updateQuantity: (productId, quantity, customizations = [], selected_price_option = null, weight_gram) => {
                const newCustIds = (customizations || []).map((c) => c.id).sort().join(',');
                const optId = selected_price_option?.id || '';
                if (quantity <= 0) {
                    get().removeItem(productId, customizations, selected_price_option, weight_gram);
                    return;
                }
                set((state) => ({
                    items: state.items.map((item) => {
                        if (item.product.id !== productId) return item;
                        const itemCustIds = (item.customizations || []).map((c) => c.id).sort().join(',');
                        const itemOptId = item.selected_price_option?.id || '';
                        const itemWeight = item.weight_gram || undefined;
                        return itemCustIds === newCustIds && itemOptId === optId && itemWeight === weight_gram ? { ...item, quantity } : item;
                    }),
                }));
            },
            clearCart: () => set({ items: [], customerName: '', manualDiscountType: null, manualDiscountValue: 0, discountReason: '' }),
            setCustomerName: (name) => set({ customerName: name }),
            getTotal: () => {
                return get().items.reduce((total, item) => {
                    const toppingsPrice = (item.customizations || []).reduce(
                        (sum, c) => sum + Number(c.price),
                        0
                    );
                    const basePrice = item.selected_price_option ? Number(item.selected_price_option.price) : Number(item.product.price);
                    
                    if (item.product.unit === 'gram' && item.weight_gram) {
                        const itemPrice = (item.weight_gram / 100) * basePrice;
                        return total + itemPrice + (toppingsPrice * item.quantity);
                    }
                    
                    return total + (basePrice + toppingsPrice) * item.quantity;
                }, 0);
            },
            getItemCount: () => {
                return get().items.reduce((count, item) => count + item.quantity, 0);
            },
            toggleUpgradeClaim: (productId, customizationId, claim, customizations = [], selected_price_option = null, weight_gram) => {
                const newCustIds = (customizations || []).map((c) => c.id).sort().join(',');
                const optId = selected_price_option?.id || '';
                set((state) => ({
                    items: state.items.map((item) => {
                        if (item.product.id !== productId) return item;
                        const itemCustIds = (item.customizations || []).map((c) => c.id).sort().join(',');
                        const itemOptId = item.selected_price_option?.id || '';
                        const itemWeight = item.weight_gram || undefined;
                        if (itemCustIds !== newCustIds || itemOptId !== optId || itemWeight !== weight_gram) return item;
                        
                        return {
                            ...item,
                            customizations: (item.customizations || []).map((c) => 
                                c.id === customizationId ? { ...c, claim_upgrade: claim } : c
                            )
                        };
                    })
                }));
            },
            setManualDiscount: (type, value, reason) => set({
                manualDiscountType: type,
                manualDiscountValue: value,
                discountReason: reason
            }),
            clearManualDiscount: () => set({
                manualDiscountType: null,
                manualDiscountValue: 0,
                discountReason: ''
            }),
        }),
        {
            name: 'ewwon-coco-pos-cart',
            storage: createJSONStorage(() => localStorage),
        }
    )
);
