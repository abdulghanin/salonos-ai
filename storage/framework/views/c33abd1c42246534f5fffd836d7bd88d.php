<?php $__env->startSection('header', 'Point of Sale'); ?>
<?php $__env->startSection('content'); ?>
<div class="grid grid-cols-3 gap-6">
    <?php if($branches->isNotEmpty()): ?>
        <form method="GET" action="<?php echo e(route('pos.create')); ?>" class="col-span-3 -mb-2">
            <label class="block text-sm font-medium mb-1">Branch</label>
            <select name="branch_id" class="w-full max-w-sm rounded-md border-gray-300" onchange="this.form.submit()">
                <option value="">Choose a branch to load its services…</option>
                <?php $__currentLoopData = $branches; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $b): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                    <option value="<?php echo e($b->id); ?>" <?php echo e($branch && $branch->id === $b->id ? 'selected' : ''); ?>><?php echo e($b->name); ?></option>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
            </select>
        </form>
    <?php endif; ?>

    <form method="POST" action="<?php echo e(route('sales.store')); ?>" id="pos-form" class="col-span-3 grid grid-cols-3 gap-6">
        <?php echo csrf_field(); ?>
        <input type="hidden" name="branch_id" value="<?php echo e($branch?->id); ?>">

        <div class="col-span-2 bg-white rounded-lg shadow p-6">

            <?php if(!$branch): ?>
                <p class="text-gray-500 text-sm">Select a branch above to see its available services.</p>
            <?php elseif($services->isEmpty()): ?>
                <p class="text-gray-500 text-sm">No active services are assigned to this branch yet.</p>
            <?php else: ?>
                <table class="w-full text-sm text-left">
                    <thead class="text-gray-500 uppercase text-xs border-b">
                        <tr>
                            <th class="py-2">Service</th>
                            <th class="py-2">Price</th>
                            <th class="py-2 w-24">Qty</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        <?php $__currentLoopData = $services; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $service): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                            <tr data-price="<?php echo e($service->price); ?>">
                                <td class="py-2"><?php echo e($service->name); ?> <span class="text-gray-400">(<?php echo e($service->duration_minutes); ?> min)</span></td>
                                <td class="py-2"><?php echo e(number_format($service->price, 2)); ?></td>
                                <td class="py-2">
                                    <input type="number" min="0" max="99" value="0"
                                           name="services[<?php echo e($loop->index); ?>][quantity]"
                                           class="qty-input w-16 rounded-md border-gray-300"
                                           data-idx="<?php echo e($loop->index); ?>">
                                    <input type="hidden" name="services[<?php echo e($loop->index); ?>][id]" value="<?php echo e($service->id); ?>">
                                </td>
                            </tr>
                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                    </tbody>
                </table>
            <?php endif; ?>
        </div>

        <div class="bg-white rounded-lg shadow p-6 space-y-4 h-fit">
            <div>
                <label class="block text-sm font-medium mb-1">Customer</label>
                <select name="customer_id" id="customer-select" class="w-full rounded-md border-gray-300">
                    <option value="">Walk-in (type name/phone below)</option>
                    <?php $__currentLoopData = $customers; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $c): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                        <option value="<?php echo e($c->id); ?>" <?php echo e($selectedCustomerId == $c->id ? 'selected' : ''); ?>>
                            <?php echo e($c->name); ?> <?php if($c->phone): ?> (<?php echo e($c->phone); ?>) <?php endif; ?>
                        </option>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                </select>
                <?php if (app(\Illuminate\Contracts\Auth\Access\Gate::class)->check('customers.create')): ?>
                    <a href="<?php echo e(route('customers.create')); ?>?return_to=<?php echo e(urlencode(route('pos.create', ['branch_id' => $branch?->id]))); ?>"
                       class="text-xs text-blue-600">+ New customer</a>
                <?php endif; ?>
            </div>
            <div id="walkin-fields">
                <label class="block text-sm font-medium mb-1">Customer name</label>
                <input type="text" name="customer_name" class="w-full rounded-md border-gray-300">
            </div>
            <div>
                <label class="block text-sm font-medium mb-1">Customer phone</label>
                <input type="text" name="customer_phone" class="w-full rounded-md border-gray-300">
            </div>
            <div>
                <label class="block text-sm font-medium mb-1">Payment method</label>
                <select name="payment_method" class="w-full rounded-md border-gray-300">
                    <option value="cash">Cash</option>
                    <option value="card">Card</option>
                    <option value="other">Other</option>
                </select>
            </div>
            <div class="grid grid-cols-2 gap-2">
                <div>
                    <label class="block text-sm font-medium mb-1">Discount</label>
                    <input type="number" step="0.01" min="0" name="discount_amount" value="0" id="discount-input" class="w-full rounded-md border-gray-300">
                </div>
                <div>
                    <label class="block text-sm font-medium mb-1">Tax</label>
                    <input type="number" step="0.01" min="0" name="tax_amount" value="0" id="tax-input" class="w-full rounded-md border-gray-300">
                </div>
            </div>

            <div class="border-t pt-4 text-sm space-y-1">
                <div class="flex justify-between"><span>Subtotal</span><span id="subtotal-display">0.00</span></div>
                <div class="flex justify-between font-semibold text-base"><span>Total</span><span id="total-display">0.00</span></div>
            </div>

            <button type="submit" class="w-full bg-gray-900 text-white px-4 py-2 rounded-md text-sm" <?php if(!$branch): echo 'disabled'; endif; ?>>
                Complete Sale
            </button>
        </div>
    </form>

    <script>
        function recalc() {
            let subtotal = 0;
            document.querySelectorAll('.qty-input').forEach(function (input) {
                const row = input.closest('tr');
                const price = parseFloat(row.dataset.price || 0);
                const qty = parseInt(input.value || 0, 10);
                subtotal += price * qty;
            });
            const discount = parseFloat(document.getElementById('discount-input')?.value || 0);
            const tax = parseFloat(document.getElementById('tax-input')?.value || 0);
            document.getElementById('subtotal-display').textContent = subtotal.toFixed(2);
            document.getElementById('total-display').textContent = (subtotal - discount + tax).toFixed(2);
        }
        document.querySelectorAll('.qty-input, #discount-input, #tax-input').forEach(function (el) {
            el.addEventListener('input', recalc);
        });
        recalc();

        const customerSelect = document.getElementById('customer-select');
        const walkinFields = document.getElementById('walkin-fields');
        function toggleWalkin() {
            walkinFields.style.display = customerSelect.value ? 'none' : '';
        }
        customerSelect?.addEventListener('change', toggleWalkin);
        toggleWalkin();
    </script>
</div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\salonos\resources\views/pos/create.blade.php ENDPATH**/ ?>