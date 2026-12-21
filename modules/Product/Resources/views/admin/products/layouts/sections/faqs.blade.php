<template v-else-if="section === 'faqs'">
    <div class="box-header">
        <h5>{{ trans('product::products.group.faqs') }}</h5>

        <div class="drag-handle">
            <i class="fa fa-ellipsis-h" aria-hidden="true"></i>
            <i class="fa fa-ellipsis-h" aria-hidden="true"></i>
        </div>
    </div>

    <div class="box-body">
        <div v-for="(faq, index) in form.faqs" :key="index" class="product-faq-item" style="margin-bottom: 16px; padding-bottom: 12px; border-bottom: 1px solid #eee;">
            <div class="form-group">
                <label class="col-sm-12 control-label text-left">
                    {{ trans('product::attributes.faq_question') }} #@{{ index + 1 }}
                </label>

                <div class="col-sm-12">
                    <input type="text" class="form-control" :name="`faqs[${index}][question]`" v-model="faq.question">
                    <span class="help-block text-red" v-if="errors.has(`faqs.${index}.question`)" v-text="errors.get(`faqs.${index}.question`)"></span>
                </div>
            </div>

            <div class="form-group">
                <label class="col-sm-12 control-label text-left">
                    {{ trans('product::attributes.faq_answer') }}
                </label>

                <div class="col-sm-12">
                    <textarea rows="3" class="form-control" :name="`faqs[${index}][answer]`" v-model="faq.answer"></textarea>
                    <span class="help-block text-red" v-if="errors.has(`faqs.${index}.answer`)" v-text="errors.get(`faqs.${index}.answer`)"></span>
                </div>
            </div>

            <div class="col-sm-12">
                <button type="button" class="btn btn-default btn-sm" @click="removeFaq(index)">
                    {{ trans('product::products.faqs.remove') }}
                </button>
            </div>

            <div class="clearfix"></div>
        </div>

        <button type="button" class="btn btn-default" @click="addFaq">
            {{ trans('product::products.faqs.add') }}
        </button>
    </div>
</template>
