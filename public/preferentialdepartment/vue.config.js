/*
 * @Description: 
 * @Version: 1.0.3
 * @Autor: chen wei
 * @Date: 2019-11-22 18:17:14
 * @LastEditors: chen wei
 * @LastEditTime: 2020-04-30 11:22:07
 */
let glob = require('glob')
let webpack = require('webpack')
//配置pages多页面获取当前文件夹下的html和js
function getEntry(globPath) {
    let entries = {};
	glob.sync(globPath).forEach(function(entry) {
        var tmp = entry.split('/').splice(-3)
		entries[tmp[1]] = {
			entry: './src/' + tmp[0] + '/' + tmp[1] + '/' + 'index.js',
			template: './src/' + tmp[0] + '/' + tmp[1] + '/' + 'index.html',
            filename: tmp[1] + '.html',
            // 在这个页面中包含的块，默认情况下会包含
            // 提取出来的通用 chunk 和 vendor chunk。
            chunks: ['chunk-vendors', 'chunk-common', tmp[1]]
		};
    });
	return entries;
}
let pages = getEntry('./src/views/**?/*.html')
console.log(pages)
//module.exports = {
//    pages,
//    devServer: {
//        index: '/list.html'
//    }
//}
module.exports = {
    pages,
    devServer: {
        index: '/',
        before: app => {
            app.get('/', (req, res) => {
                for(let i in pages){
                    res.write(`<a target="_self" style="font-size:20px;" href="/${i}">/${i}</a></br>`);
                }
                res.end()
            })
        },
        proxy: {
            '/appapi': {
                target: 'http://www.xingqiutehuibu.com/appapi/', //对应自己的接口
                    changeOrigin: true,
                    ws: true,
                    pathRewrite: {
                    '^/appapi': ''
                }
            }
        }
    },
}