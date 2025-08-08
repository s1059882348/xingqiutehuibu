/*
 * @Description: 
 * @Version: 1.0.3
 * @Autor: chen wei
 * @Date: 2020-05-11 09:06:03
 * @LastEditors: chen wei
 * @LastEditTime: 2020-05-11 14:54:06
 */
/* eslint-disable */
import Vue from 'vue'
import Vant from 'vant'; // vant
import '@/assets/css/reset.css'; // 样式重置
import '@/assets/css/animate.css'; // 动画样式的映入
import 'vant/lib/index.css';

import axios from 'axios'
import TouchRipple from '@/components/clickActive/TouchRipple'
Vue.component('TouchRipple',TouchRipple)
Vue.use(Vant);
let app = new Vue()
Vue.prototype.$bus = app
Vue.prototype.$axios = axios

let com = {
    showLoading() {
        app.$toast.loading({
            message: '加载中...',
            forbidClick: true,
            duration: 0
        })
    },
    closeLoading() {
        app.$toast.clear()
    },
    getArgs() {
        var args = new Object()
        var query = !window.location.search
            ? window.location.hash.substring(window.location.hash.indexOf('?') + 1)
            : window.location.search.substring(1)
        var pairs = query.split('&')
        for (var i = 0; i < pairs.length; i++) {
            var pos = pairs[i].indexOf('=')
            if (pos == -1) continue
            var argname = pairs[i].substring(0, pos)
            var value = pairs[i].substring(pos + 1)
            value = decodeURIComponent(value)
            args[argname] = value
        }
        return args
    }
}

export {
    com,
}
